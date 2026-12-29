$(function () {
    $.getJSON('api/csrf.php').done(function (data) {
        $.ajaxSetup({ headers: { 'X-CSRF-Token': data.csrf_token } });

        $.getJSON('api/me.php').done(function () {
            window.location.href = 'chat.html';
        });
    });

    $('.tab').on('click', function () {
        $('.tab').removeClass('active');
        $(this).addClass('active');
        $('form').prop('hidden', true);
        $('#' + $(this).data('form')).prop('hidden', false);
        $('#error').prop('hidden', true);
        $('#info').prop('hidden', true);
    });

    // Send a form to the API
    function submit(form, url) {
        $.post(url, $(form).serialize())
            .done(function (data) {
                goToNextStep(data);
            })
            .fail(function (xhr) {
                showError(xhr);
            });
    }

    $('#login-form').on('submit', function (e) {
        e.preventDefault();
        submit(this, 'api/login.php');
    });

    $('#register-form').on('submit', function (e) {
        e.preventDefault();
        var pwd1 = $('#password1').val();
        var pwd2 = $('#password2').val();

        if (!password_ok(pwd1)) {
            $('#error').text('Password needs 8+ characters, a capital letter and a number').prop('hidden', false);
            return;
        }
        if (pwd1 !== pwd2) {
            $('#error').text('Passwords do not match').prop('hidden', false);
            return;
        }
        submit(this, 'api/register.php');
    });

    //email code
    $('#verify-form').on('submit', function (e) {
        e.preventDefault();
        $('#info').prop('hidden', true);
        submit(this, 'api/verify_email.php');
    });

    $('#resend').on('click', function () {
        $('#error').prop('hidden', true);
        $.post('api/resend_code.php')
            .done(function () {
                showInfo('A new code was sent to your email.');
            })
            .fail(function (xhr) {
                showError(xhr);
            });
    });

    //first authenticator code (setup)
    $('#totp-setup-form').on('submit', function (e) {
        e.preventDefault();
        $('#info').prop('hidden', true);
        submit(this, 'api/totp_enable.php');
    });

    //authenticator code at login
    $('#totp-form').on('submit', function (e) {
        e.preventDefault();
        submit(this, 'api/verify_totp.php');
    });

    $('#password1').on('keyup', function () {
        check_password1();
    });
    $('#password2').on('keyup', function () {
        check_password2();
    });

    $('#register-form input[name=username]').on('blur', function () {
        check_available('username', $(this).val(), '#username-status');
    });
    $('#register-form input[name=email]').on('blur', function () {
        check_available('email', $(this).val(), '#email-status');
    });
});

function goToNextStep(data) {
    if (data.next === 'verify_email') {
        showVerifyForm(data.email_sent);
    } else if (data.next === 'setup_totp') {
        showTotpSetup();
    } else if (data.next === 'verify_totp') {
        showOnly('#totp-form');
    } else {
        window.location.href = 'chat.html';
    }
}

// Hide the tabs, all forms and messages, then show one form
function showOnly(formId) {
    $('.tabs').prop('hidden', true);
    $('form').prop('hidden', true);
    $('#error').prop('hidden', true);
    $('#info').prop('hidden', true);
    $(formId).prop('hidden', false);
}

function showVerifyForm(emailSent) {
    showOnly('#verify-form');
    if (emailSent) {
        showInfo('We sent a 6-digit code to your email.');
    } else {
        $('#error').text('We could not send the email. Press "Send a new code".').prop('hidden', false);
    }
}

// Ask the server for a new secret and draw it as a QR code
function showTotpSetup() {
    showOnly('#totp-setup-form');
    $.post('api/totp_setup.php')
        .done(function (data) {
            $('#totp-qr').empty();
            new QRCode(document.getElementById('totp-qr'), {
                text: data.uri,
                width: 180,
                height: 180
            });
            $('#totp-secret').text(data.secret);
        })
        .fail(function (xhr) {
            showError(xhr);
        });
}

function showInfo(text) {
    $('#info').text(text).prop('hidden', false);
}

function showError(xhr) {
    var message = 'Something went wrong';
    if (xhr.responseJSON) {
        message = xhr.responseJSON.error;
    }
    $('#info').prop('hidden', true);
    $('#error').text(message).prop('hidden', false);
}

function password_ok(pwd) {
    return pwd.length >= 8 && /[A-Z]/.test(pwd) && /[0-9]/.test(pwd);
}

function set_rule(selector, ok) {
    if (ok) {
        $(selector).addClass('ok');
    } else {
        $(selector).removeClass('ok');
    }
}

function check_password1() {
    var pwd = $('#password1').val();

    set_rule('#rule-length', pwd.length >= 8);
    set_rule('#rule-upper', /[A-Z]/.test(pwd));
    set_rule('#rule-number', /[0-9]/.test(pwd));

    if (password_ok(pwd)) {
        $('#password1').removeClass('weak').addClass('strong');
    } else {
        $('#password1').removeClass('strong').addClass('weak');
    }

    if ($('#password2').val() !== '') {
        check_password2();
    }
}

function check_password2() {
    var pwd1 = $('#password1').val();
    var pwd2 = $('#password2').val();

    if (password_ok(pwd1) && pwd1 === pwd2) {
        $('#password2').removeClass('mismatch').addClass('match');
        $('#pwd-match').text('Passwords match').attr('class', 'ok');
    } else {
        $('#password2').removeClass('match').addClass('mismatch');
        $('#pwd-match').text('Passwords do not match').attr('class', '');
    }
}

function check_available(field, value, selector) {
    value = $.trim(value);
    if (value === '') {
        $(selector).text('').attr('class', '');
        return;
    }

    var data = {};
    data[field] = value;

    $.getJSON('api/check_register.php', data).done(function (res) {
        if (res.available) {
            $(selector).text('Available').attr('class', 'ok');
        } else {
            $(selector).text('Already taken').attr('class', '');
        }
    });
}