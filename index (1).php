<?php
// ---------- PHP: handles form submission (AJAX POST to this same file) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: text/html; charset=UTF-8');

    function clean($v) { return htmlspecialchars(trim($v ?? ''), ENT_QUOTES, 'UTF-8'); }

    $name    = clean($_POST['fullname'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $dob     = trim($_POST['dob'] ?? '');
    $gender  = clean($_POST['gender'] ?? '');
    $course  = clean($_POST['course'] ?? '');
    $address = clean($_POST['address'] ?? '');
    $interests = isset($_POST['interests']) && is_array($_POST['interests']) ? $_POST['interests'] : [];

    $errors = [];
    if (!preg_match("/^[A-Za-z .'-]{3,}$/", $name)) $errors[] = 'Invalid name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (!preg_match('/^[6-9][0-9]{9}$/', $phone)) $errors[] = 'Invalid mobile number.';
    $d = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$d || $d >= new DateTime()) $errors[] = 'Invalid date of birth.';
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) $errors[] = 'Invalid gender.';
    if ($course === '') $errors[] = 'Course is required.';
    if (strlen($address) < 10) $errors[] = 'Address is too short.';

    if ($errors) {
        echo '<div class="alert-error"><strong>Please fix the following:</strong><ul>';
        foreach ($errors as $e) echo '<li>' . $e . '</li>';
        echo '</ul></div>';
        exit;
    }

    $age = $d->diff(new DateTime())->y;
    $ref = 'REG' . date('Ymd') . '-' . strtoupper(substr(md5($email . microtime()), 0, 6));
    $badges = '';
    foreach ($interests as $i) $badges .= '<span class="badge">' . clean($i) . '</span>';
    if ($badges === '') $badges = '<em>None selected</em>';
    ?>
    <div class="card">
      <h2>&#10004; Registration Successful</h2>
      <table>
        <tr><th>Reference No.</th><td><?= $ref ?></td></tr>
        <tr><th>Full Name</th><td><?= $name ?></td></tr>
        <tr><th>Email</th><td><?= htmlspecialchars($email) ?></td></tr>
        <tr><th>Mobile</th><td><?= htmlspecialchars($phone) ?></td></tr>
        <tr><th>Date of Birth</th><td><?= $d->format('d F Y') ?> (Age: <?= $age ?>)</td></tr>
        <tr><th>Gender</th><td><?= $gender ?></td></tr>
        <tr><th>Course</th><td><?= $course ?></td></tr>
        <tr><th>Interests</th><td><?= $badges ?></td></tr>
        <tr><th>Address</th><td><?= nl2br($address) ?></td></tr>
      </table>
      <div class="foot">
        <span>Submitted on <?= date('d M Y, h:i A') ?></span>
        <button id="printBtn" class="no-print">Print</button>
      </div>
    </div>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Online Registration Form</title>
<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: "Segoe UI", Arial, sans-serif; background: linear-gradient(135deg, #e8eefc, #f6f0ff); color: #222; padding: 24px; }
.container { max-width: 820px; margin: auto; background: #fff; padding: 32px; border-radius: 14px; box-shadow: 0 10px 30px rgba(0,0,0,.1); }
header h1 { margin: 0 0 4px; color: #3b4cca; }
header p { margin: 0 0 24px; color: #666; }
.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px 20px; }
.field { display: flex; flex-direction: column; margin-bottom: 14px; }
label { font-weight: 600; margin-bottom: 6px; font-size: .92rem; }
input[type=text], input[type=email], input[type=tel], input[type=date], select, textarea { padding: 10px 12px; border: 1.5px solid #ccd; border-radius: 8px; font-size: 1rem; font-family: inherit; }
input:focus, select:focus, textarea:focus { outline: none; border-color: #3b4cca; box-shadow: 0 0 0 3px rgba(59,76,202,.15); }
.inline { display: flex; flex-wrap: wrap; gap: 14px; }
.inline label { font-weight: 400; display: flex; align-items: center; gap: 6px; margin: 0; }
.error { color: #d63031; font-size: .8rem; min-height: 1em; margin-top: 4px; }
.invalid { border-color: #d63031 !important; }
.actions { display: flex; gap: 12px; margin-top: 8px; }
button { padding: 12px 28px; border: none; border-radius: 8px; font-size: 1rem; cursor: pointer; background: #3b4cca; color: #fff; transition: .2s; }
button:hover { background: #2c3aa3; }
button.secondary { background: #e4e6f0; color: #333; }
button.secondary:hover { background: #d3d6e6; }
button:disabled { opacity: .6; cursor: wait; }
#result { margin-top: 32px; }
.card { border: 2px solid #3b4cca; border-radius: 12px; overflow: hidden; animation: fade .5s ease; }
.card h2 { margin: 0; padding: 14px 20px; background: #3b4cca; color: #fff; font-size: 1.2rem; }
.card table { width: 100%; border-collapse: collapse; }
.card th, .card td { padding: 12px 20px; text-align: left; border-bottom: 1px solid #eee; vertical-align: top; }
.card th { width: 35%; background: #f4f6ff; color: #3b4cca; }
.card .foot { padding: 12px 20px; font-size: .85rem; color: #666; display: flex; justify-content: space-between; align-items: center; }
.badge { display: inline-block; background: #e7f6ec; color: #1e7a3c; padding: 2px 10px; border-radius: 20px; font-size: .8rem; margin: 2px 4px 2px 0; }
.alert-error { background: #ffeaea; border: 1px solid #d63031; color: #a82020; padding: 14px; border-radius: 8px; }
@keyframes fade { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
@media (max-width: 640px) { .grid { grid-template-columns: 1fr; } .container { padding: 20px; } }
@media print { body { background: #fff; padding: 0; } form, header, .no-print { display: none !important; } .container { box-shadow: none; } }
</style>
</head>
<body>
<div class="container">
  <header>
    <h1>Student Registration</h1>
    <p>Fill in the details below and click <strong>Register</strong>.</p>
  </header>

  <form id="regForm" novalidate>
    <div class="grid">
      <div class="field">
        <label for="fullname">Full Name *</label>
        <input type="text" id="fullname" name="fullname" placeholder="e.g. Anita Sharma">
        <span class="error"></span>
      </div>
      <div class="field">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" placeholder="you@example.com">
        <span class="error"></span>
      </div>
      <div class="field">
        <label for="phone">Mobile Number *</label>
        <input type="tel" id="phone" name="phone" placeholder="10-digit number" maxlength="10">
        <span class="error"></span>
      </div>
      <div class="field">
        <label for="dob">Date of Birth *</label>
        <input type="date" id="dob" name="dob">
        <span class="error"></span>
      </div>
      <div class="field" id="genderField">
        <label>Gender *</label>
        <div class="inline">
          <label><input type="radio" name="gender" value="Male"> Male</label>
          <label><input type="radio" name="gender" value="Female"> Female</label>
          <label><input type="radio" name="gender" value="Other"> Other</label>
        </div>
        <span class="error"></span>
      </div>
      <div class="field">
        <label for="course">Course *</label>
        <select id="course" name="course">
          <option value="">-- Select --</option>
          <option>B.Sc. Computer Science</option>
          <option>BCA</option>
          <option>B.Tech</option>
          <option>MCA</option>
          <option>M.Sc. Computer Science</option>
        </select>
        <span class="error"></span>
      </div>
    </div>

    <div class="field">
      <label>Interests</label>
      <div class="inline">
        <label><input type="checkbox" name="interests[]" value="Web Development"> Web Development</label>
        <label><input type="checkbox" name="interests[]" value="Data Science"> Data Science</label>
        <label><input type="checkbox" name="interests[]" value="Networking"> Networking</label>
        <label><input type="checkbox" name="interests[]" value="Cyber Security"> Cyber Security</label>
      </div>
    </div>

    <div class="field">
      <label for="address">Address *</label>
      <textarea id="address" name="address" rows="3" placeholder="House no, street, city, PIN"></textarea>
      <span class="error"></span>
    </div>

    <div class="actions">
      <button type="submit" id="submitBtn">Register</button>
      <button type="reset" id="resetBtn" class="secondary">Reset</button>
    </div>
  </form>

  <section id="result" hidden></section>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(function () {
  function setError($el, msg) {
    $el.closest('.field').find('.error').first().text(msg);
    $el.toggleClass('invalid', !!msg);
  }

  function validate() {
    var ok = true;
    var name = $.trim($('#fullname').val()), email = $.trim($('#email').val()),
        phone = $.trim($('#phone').val()), dob = $('#dob').val(),
        course = $('#course').val(), address = $.trim($('#address').val());

    if (!/^[A-Za-z .'-]{3,}$/.test(name)) { setError($('#fullname'), 'Enter a valid name (min 3 letters).'); ok = false; } else setError($('#fullname'), '');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { setError($('#email'), 'Enter a valid email.'); ok = false; } else setError($('#email'), '');
    if (!/^[6-9]\d{9}$/.test(phone)) { setError($('#phone'), 'Enter a valid 10-digit mobile number.'); ok = false; } else setError($('#phone'), '');
    if (!dob || new Date(dob) >= new Date()) { setError($('#dob'), 'Select a valid date of birth.'); ok = false; } else setError($('#dob'), '');
    if (!$('input[name=gender]:checked').length) { $('#genderField .error').text('Select a gender.'); ok = false; } else $('#genderField .error').text('');
    if (!course) { setError($('#course'), 'Please choose a course.'); ok = false; } else setError($('#course'), '');
    if (address.length < 10) { setError($('#address'), 'Address must be at least 10 characters.'); ok = false; } else setError($('#address'), '');
    return ok;
  }

  $('#regForm').on('submit', function (e) {
    e.preventDefault();
    if (!validate()) return;
    var $btn = $('#submitBtn').prop('disabled', true).text('Submitting...');
    $.ajax({ url: window.location.pathname, method: 'POST', data: $(this).serialize(), dataType: 'html' })
      .done(function (html) {
        $('#result').html(html).hide().fadeIn(400);
        $('html, body').animate({ scrollTop: $('#result').offset().top - 20 }, 500);
      })
      .fail(function () {
        $('#result').html('<div class="alert-error">Could not reach the server. Make sure PHP is running.</div>').fadeIn();
      })
      .always(function () { $btn.prop('disabled', false).text('Register'); });
  });

  $('#resetBtn').on('click', function () {
    $('.error').text(''); $('.invalid').removeClass('invalid'); $('#result').fadeOut();
  });

  $(document).on('click', '#printBtn', function () { window.print(); });
});
</script>
</body>
</html>
