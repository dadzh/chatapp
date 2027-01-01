var me = null;
var users = [];
var groups = [];

$(function () {
    $.getJSON('api/csrf.php').done(function (tokenData) {
        $.ajaxSetup({ headers: { 'X-CSRF-Token': tokenData.csrf_token } });

        $.getJSON('api/me.php')
            .done(function (data) {
                // The server checks the role again on every admin request.
                if (data.user.role !== 'admin') {
                    window.location.href = 'chat.html';
                    return;
                }
                me = data.user;
                $('#admin').prop('hidden', false);
                loadAll();
            })
            .fail(function () {
                window.location.href = 'index.html';
            });
    });

    $('.tab').on('click', function () {
        $('.tab').removeClass('active');
        $(this).addClass('active');
        $('main section').prop('hidden', true);
        $('#' + $(this).data('section')).prop('hidden', false);
    });

    // Loaded only when opened, because each view is written to the activity log
    $('#messages-tab').on('click', loadMessages);

    $('#user-search').on('input', showUsers);
    $('#group-search').on('input', showGroups);
    $('#add-user').on('click', function () { openUserForm(null); });
    $('#add-group').on('click', function () { openGroupForm(null); });
    $('.cancel').on('click', function () { $(this).closest('dialog')[0].close(); });

    $('#user-form').on('submit', function (e) {
        e.preventDefault();
        var isNew = this.elements.id.value === '';
        save(this, isNew ? 'api/admin_create_user.php' : 'api/admin_update_user.php');
    });
    $('#admin-group-form').on('submit', function (e) {
        e.preventDefault();
        save(this, 'api/admin_save_group.php');
    });
});

function errorText(xhr) {
    return xhr.responseJSON ? xhr.responseJSON.error : 'Something went wrong';
}

function showPageError(xhr) {
    if (xhr.status === 401) {
        window.location.href = 'index.html';
        return;
    }
    $('#error').text(errorText(xhr)).prop('hidden', false);
}

// Users first, because the groups table shows member names
function loadAll() {
    $('#error').prop('hidden', true);
    $.getJSON('api/admin_users.php').done(function (data) {
        users = data.users;
        showUsers();
        $.getJSON('api/admin_groups.php').done(function (data) {
            groups = data.groups;
            showGroups();
        }).fail(showPageError);
    }).fail(showPageError);
    $.getJSON('api/admin_activity.php').done(function (data) {
        showActivity(data.entries);
    }).fail(showPageError);
}

function row(cells) {
    var tr = $('<tr>');
    cells.forEach(function (cell) {
        var td = $('<td>');
        if (cell instanceof $) {
            td.append(cell);
        } else {
            td.text(cell);
        }
        tr.append(td);
    });
    return tr;
}

function emptyRow(columns, text) {
    return $('<tr>').append($('<td>').attr('colspan', columns).text(text));
}

function actions(name, onEdit, onDelete) {
    var box = $('<div>').addClass('row-actions');
    box.append($('<button type="button">').text('Edit').attr('aria-label', 'Edit ' + name).on('click', onEdit));
    if (onDelete) {
        box.append($('<button type="button">').addClass('danger').text('Delete')
            .attr('aria-label', 'Delete ' + name).on('click', onDelete));
    }
    return box;
}

function matches(selector, text) {
    return text.toLowerCase().indexOf($(selector).val().trim().toLowerCase()) !== -1;
}

function showUsers() {
    var body = $('#user-rows').empty();
    users.forEach(function (u) {
        if (!matches('#user-search', u.username + ' ' + u.display_name + ' ' + u.email)) {
            return;
        }
        var status = 'Active';
        if (!Number(u.is_active)) {
            status = 'Deactivated';
        } else if (!Number(u.email_verified)) {
            status = 'Email not verified';
        }
        var onDelete = u.id === me.id ? null : function () { deleteUser(u); };
        body.append(row([
            u.username, u.display_name, u.email,
            u.role === 'admin' ? 'Admin' : 'User',
            status,
            Number(u.totp_enabled) ? 'On' : 'Not set up',
            actions(u.username, function () { openUserForm(u); }, onDelete)
        ]));
    });
    if (body.children().length === 0) {
        body.append(emptyRow(7, 'No users found'));
    }
}

function showGroups() {
    var names = {};
    users.forEach(function (u) { names[u.id] = u.display_name; });

    var body = $('#group-rows').empty();
    groups.forEach(function (g) {
        var members = g.member_ids.map(function (id) { return names[id] || '?'; }).join(', ');
        if (!matches('#group-search', g.name + ' ' + members)) {
            return;
        }
        body.append(row([
            g.name, members || 'No members', g.created_by || 'Admin panel or removed user',
            actions(g.name, function () { openGroupForm(g); }, function () { deleteGroup(g); })
        ]));
    });
    if (body.children().length === 0) {
        body.append(emptyRow(4, 'No groups found'));
    }
}

function showActivity(entries) {
    var body = $('#activity-rows').empty();
    entries.forEach(function (e) {
        body.append(row([e.created_at, e.admin_name, e.action]));
    });
    if (entries.length === 0) {
        body.append(emptyRow(3, 'Nothing yet'));
    }
}

function loadMessages() {
    $.getJSON('api/admin_messages.php').done(function (data) {
        var body = $('#message-rows').empty();
        data.messages.forEach(function (m) {
            body.append(row([m.created_at, m.conversation_id, m.sender_name, m.body]));
        });
        if (data.messages.length === 0) {
            body.append(emptyRow(4, 'No messages yet'));
        }
    }).fail(showPageError);
}

function openUserForm(user) {
    var form = $('#user-form')[0];
    form.reset();
    $(form).find('.error').prop('hidden', true);
    form.elements.id.value = user ? user.id : '';
    form.elements.username.disabled = !!user;
    form.elements.password.required = !user;
    $('#password-field').prop('hidden', !!user);
    $('#status-field').prop('hidden', !user);
    $('#user-dialog-title').text(user ? 'Edit user' : 'Add user');

    // Admins cannot demote or deactivate themselves
    var isMe = !!user && user.id === me.id;
    $(form.elements.role).find('[value=user]').prop('disabled', isMe);
    $(form.elements.is_active).find('[value=0]').prop('disabled', isMe);

    if (user) {
        form.elements.username.value = user.username;
        form.elements.display_name.value = user.display_name;
        form.elements.email.value = user.email;
        form.elements.role.value = user.role;
        form.elements.is_active.value = String(user.is_active);
    }
    $('#user-dialog')[0].showModal();
}

function openGroupForm(group) {
    var form = $('#admin-group-form')[0];
    form.reset();
    $(form).find('.error').prop('hidden', true);
    form.elements.id.value = group ? group.id : '';
    form.elements.name.value = group ? group.name : '';
    $('#group-dialog-title').text(group ? 'Edit group' : 'Add group');

    var list = $('#member-list').empty();
    users.forEach(function (u) {
        var isMember = !!group && group.member_ids.indexOf(u.id) !== -1;
        var box = $('<input>').attr({ type: 'checkbox', name: 'user_ids[]' }).val(u.id).prop('checked', isMember);
        list.append($('<label>').append(box).append($('<span>').text(u.display_name + ' (' + u.username + ')')));
    });
    $('#group-dialog')[0].showModal();
}

function save(form, url) {
    var button = $(form).find('[type=submit]').prop('disabled', true);
    $.post(url, $(form).serialize())
        .done(function () {
            $(form).closest('dialog')[0].close();
            loadAll();
        })
        .fail(function (xhr) {
            $(form).find('.error').text(errorText(xhr)).prop('hidden', false);
        })
        .always(function () {
            button.prop('disabled', false);
        });
}

function deleteUser(user) {
    var question = 'Permanently delete ' + user.username + ', all their messages and their direct chats?\n\n'
        + 'To only block the account, use Edit and set the status to Deactivated.';
    if (confirm(question)) {
        $.post('api/admin_delete_user.php', { id: user.id }).done(loadAll).fail(showPageError);
    }
}

function deleteGroup(group) {
    if (confirm('Permanently delete the group "' + group.name + '" and all its messages?')) {
        $.post('api/admin_delete_group.php', { id: group.id }).done(loadAll).fail(showPageError);
    }
}
