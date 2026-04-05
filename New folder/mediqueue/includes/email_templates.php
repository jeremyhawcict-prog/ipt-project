<?php
/**
 * MediQueue — HTML Email Templates
 * All templates use inline CSS for maximum Gmail / Outlook compatibility.
 * Max width: 600px, teal brand palette.
 */

/**
 * Shared wrapper: wraps content in a branded email shell.
 */
function _emailWrapper(string $headerBg, string $headerIcon, string $headerTitle, string $bodyContent): string
{
    return '
    <!DOCTYPE html>
    <html lang="en">
    <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>
    <body style="margin:0;padding:0;background:#F1F5F9;font-family:Arial,Helvetica,sans-serif;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F1F5F9;padding:32px 16px;">
        <tr><td align="center">
          <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFFFFF;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.06);">

            <!-- Header -->
            <tr>
              <td style="background:' . $headerBg . ';padding:28px 32px;text-align:center;">
                <div style="font-size:28px;margin-bottom:8px;">' . $headerIcon . '</div>
                <h1 style="margin:0;color:#FFFFFF;font-size:22px;font-weight:700;">' . $headerTitle . '</h1>
              </td>
            </tr>

            <!-- Body -->
            <tr>
              <td style="padding:32px 32px 24px;">
                ' . $bodyContent . '
              </td>
            </tr>

            <!-- Footer -->
            <tr>
              <td style="background:#F8FAFC;padding:20px 32px;border-top:1px solid #E2E8F0;text-align:center;">
                <p style="margin:0 0 4px;color:#3D6A8A;font-size:14px;font-weight:700;">MediQueue</p>
                <p style="margin:0;color:#94A3B8;font-size:12px;">Your Health, Our Priority</p>
                <p style="margin:8px 0 0;color:#94A3B8;font-size:11px;">MediQueue Clinic, Quezon City, Philippines | (02) 8123-4567</p>
              </td>
            </tr>

          </table>

          <p style="margin:16px 0 0;color:#94A3B8;font-size:11px;text-align:center;">
            &copy; ' . date('Y') . ' MediQueue. Bulacan State University &ndash; BSIT 2H G2
          </p>
        </td></tr>
      </table>
    </body>
    </html>';
}

/**
 * Reusable appointment details block.
 */
function _appointmentDetailsBlock(string $doctorName, string $date, string $time, string $reason = ''): string
{
    $html = '
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F0FDFA;border:1px solid #CCFBF1;border-radius:8px;margin:16px 0;">
      <tr>
        <td style="padding:16px 20px;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
            <tr>
              <td style="padding:6px 0;color:#64748B;font-size:13px;width:120px;vertical-align:top;">Doctor:</td>
              <td style="padding:6px 0;color:#1E293B;font-size:14px;font-weight:600;">' . htmlspecialchars($doctorName) . '</td>
            </tr>
            <tr>
              <td style="padding:6px 0;color:#64748B;font-size:13px;vertical-align:top;">Date:</td>
              <td style="padding:6px 0;color:#1E293B;font-size:14px;font-weight:600;">' . htmlspecialchars($date) . '</td>
            </tr>
            <tr>
              <td style="padding:6px 0;color:#64748B;font-size:13px;vertical-align:top;">Time:</td>
              <td style="padding:6px 0;color:#1E293B;font-size:14px;font-weight:600;">' . htmlspecialchars($time) . '</td>
            </tr>';

    if ($reason) {
        $html .= '
            <tr>
              <td style="padding:6px 0;color:#64748B;font-size:13px;vertical-align:top;">Reason:</td>
              <td style="padding:6px 0;color:#1E293B;font-size:14px;">' . htmlspecialchars($reason) . '</td>
            </tr>';
    }

    $html .= '
          </table>
        </td>
      </tr>
    </table>';

    return $html;
}

/**
 * CTA button block.
 */
function _ctaButton(string $url, string $label, string $bg = '#3D6A8A'): string
{
    return '
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0;">
      <tr><td align="center">
        <a href="' . htmlspecialchars($url) . '" style="display:inline-block;padding:14px 36px;background:' . $bg . ';color:#FFFFFF;font-size:15px;font-weight:700;text-decoration:none;border-radius:8px;">
          ' . htmlspecialchars($label) . '
        </a>
      </td></tr>
    </table>';
}


/* ================================================================
   EMAIL TEMPLATE FUNCTIONS
   ================================================================ */

/**
 * Appointment booked / confirmation email.
 */
function emailAppointmentConfirmation(string $patientName, string $doctorName, string $date, string $time, string $reason = ''): string
{
    $body = '
        <p style="margin:0 0 8px;color:#1E293B;font-size:16px;">Hi <strong>' . htmlspecialchars($patientName) . '</strong>,</p>
        <p style="margin:0 0 16px;color:#475569;font-size:14px;line-height:1.7;">
          Your appointment has been <strong style="color:#3D6A8A;">confirmed</strong>. Here are the details:
        </p>
        ' . _appointmentDetailsBlock($doctorName, $date, $time, $reason) . '
        <p style="margin:0;color:#475569;font-size:14px;line-height:1.7;">
          Please arrive 10 minutes before your scheduled time. If you need to cancel or reschedule, please do so at least 24 hours in advance.
        </p>
        ' . _ctaButton(BASE_URL . 'pages/patient/my-appointments.php', 'View My Appointments');

    return _emailWrapper('#3D6A8A', '&#9989;', 'Appointment Confirmed', $body);
}

/**
 * Appointment reminder email.
 */
function emailAppointmentReminder(string $patientName, string $doctorName, string $date, string $time): string
{
    $body = '
        <p style="margin:0 0 8px;color:#1E293B;font-size:16px;">Hi <strong>' . htmlspecialchars($patientName) . '</strong>,</p>
        <p style="margin:0 0 16px;color:#475569;font-size:14px;line-height:1.7;">
          This is a friendly reminder that you have an upcoming appointment <strong>tomorrow</strong>. Please don&#39;t forget!
        </p>
        ' . _appointmentDetailsBlock($doctorName, $date, $time) . '
        <p style="margin:0;color:#475569;font-size:14px;line-height:1.7;">
          Remember to bring any relevant medical documents or test results. See you soon!
        </p>
        ' . _ctaButton(BASE_URL . 'pages/patient/my-appointments.php', 'View Appointment', '#F59E0B');

    return _emailWrapper('#D97706', '&#128276;', 'Appointment Reminder', $body);
}

/**
 * Appointment cancellation email.
 */
function emailAppointmentCancellation(string $patientName, string $doctorName, string $date, string $time): string
{
    $body = '
        <p style="margin:0 0 8px;color:#1E293B;font-size:16px;">Hi <strong>' . htmlspecialchars($patientName) . '</strong>,</p>
        <p style="margin:0 0 16px;color:#475569;font-size:14px;line-height:1.7;">
          We&#39;re sorry to inform you that the following appointment has been <strong style="color:#EF4444;">cancelled</strong>:
        </p>
        ' . _appointmentDetailsBlock($doctorName, $date, $time) . '
        <p style="margin:0;color:#475569;font-size:14px;line-height:1.7;">
          If you didn&#39;t initiate this cancellation, please contact our clinic. You can also book a new appointment at any time.
        </p>
        ' . _ctaButton(BASE_URL . 'pages/patient/book-appointment.php', 'Book New Appointment');

    return _emailWrapper('#EF4444', '&#10060;', 'Appointment Cancelled', $body);
}

/**
 * Appointment rescheduled email.
 */
function emailAppointmentRescheduled(string $patientName, string $doctorName, string $newDate, string $newTime): string
{
    $body = '
        <p style="margin:0 0 8px;color:#1E293B;font-size:16px;">Hi <strong>' . htmlspecialchars($patientName) . '</strong>,</p>
        <p style="margin:0 0 16px;color:#475569;font-size:14px;line-height:1.7;">
          Your appointment has been <strong style="color:#3B82F6;">rescheduled</strong>. Here are the updated details:
        </p>
        ' . _appointmentDetailsBlock($doctorName, $newDate, $newTime) . '
        <p style="margin:0;color:#475569;font-size:14px;line-height:1.7;">
          Please take note of the new date and time. If this doesn&#39;t work for you, feel free to reschedule again from your dashboard.
        </p>
        ' . _ctaButton(BASE_URL . 'pages/patient/my-appointments.php', 'View Appointments', '#3B82F6');

    return _emailWrapper('#3B82F6', '&#128197;', 'Appointment Rescheduled', $body);
}

/**
 * Welcome email for new registrations.
 */
function emailWelcome(string $patientName): string
{
    $body = '
        <p style="margin:0 0 8px;color:#1E293B;font-size:16px;">Hi <strong>' . htmlspecialchars($patientName) . '</strong>,</p>
        <p style="margin:0 0 16px;color:#475569;font-size:14px;line-height:1.7;">
          Welcome to <strong style="color:#3D6A8A;">MediQueue</strong>! We&#39;re excited to have you on board. Here&#39;s what you can do:
        </p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;">
          <tr>
            <td style="padding:10px 0;color:#1E293B;font-size:14px;">&#128204; <strong>Book Appointments</strong> — Schedule visits with our doctors in just a few clicks</td>
          </tr>
          <tr>
            <td style="padding:10px 0;color:#1E293B;font-size:14px;">&#128203; <strong>View Medical Records</strong> — Access your consultation history anytime</td>
          </tr>
          <tr>
            <td style="padding:10px 0;color:#1E293B;font-size:14px;">&#11088; <strong>Leave Feedback</strong> — Rate your experience and help us improve</td>
          </tr>
          <tr>
            <td style="padding:10px 0;color:#1E293B;font-size:14px;">&#128276; <strong>Get Notifications</strong> — Receive reminders before your appointments</td>
          </tr>
        </table>
        ' . _ctaButton(BASE_URL . 'pages/patient/dashboard.php', 'Go to Dashboard');

    return _emailWrapper('#3D6A8A', '&#127881;', 'Welcome to MediQueue!', $body);
}

/**
 * Password reset email.
 */
function emailPasswordReset(string $name, string $resetLink): string
{
    $body = '
        <p style="margin:0 0 8px;color:#1E293B;font-size:16px;">Hi <strong>' . htmlspecialchars($name) . '</strong>,</p>
        <p style="margin:0 0 16px;color:#475569;font-size:14px;line-height:1.7;">
          We received a request to reset your password. Click the button below to set a new password:
        </p>
        ' . _ctaButton($resetLink, 'Reset My Password') . '
        <p style="margin:0 0 8px;color:#475569;font-size:13px;line-height:1.7;">
          This link will expire in <strong>1 hour</strong>. If you didn&#39;t request this, you can safely ignore this email — your password will remain unchanged.
        </p>
        <p style="margin:16px 0 0;padding:12px 16px;background:#FEF3C7;border-radius:6px;color:#92400E;font-size:12px;">
          &#9888;&#65039; If the button doesn&#39;t work, copy and paste this link into your browser:<br>
          <a href="' . htmlspecialchars($resetLink) . '" style="color:#3D6A8A;word-break:break-all;">' . htmlspecialchars($resetLink) . '</a>
        </p>';

    return _emailWrapper('#134E4A', '&#128272;', 'Password Reset Request', $body);
}

/**
 * Email verification email.
 */
function emailVerification(string $name, string $verifyLink): string
{
    $body = '
        <p style="margin:0 0 8px;color:#1E293B;font-size:16px;">Hi <strong>' . htmlspecialchars($name) . '</strong>,</p>
        <p style="margin:0 0 16px;color:#475569;font-size:14px;line-height:1.7;">
          Welcome to MediQueue! Please verify your email address by clicking the button below:
        </p>
        ' . _ctaButton($verifyLink, 'Verify My Email') . '
        <p style="margin:0 0 8px;color:#475569;font-size:13px;line-height:1.7;">
          This helps us confirm your identity and keep your account secure.
        </p>
        <p style="margin:16px 0 0;padding:12px 16px;background:#FEF3C7;border-radius:6px;color:#92400E;font-size:12px;">
          &#9888;&#65039; If the button doesn&#39;t work, copy and paste this link into your browser:<br>
          <a href="' . htmlspecialchars($verifyLink) . '" style="color:#3D6A8A;word-break:break-all;">' . htmlspecialchars($verifyLink) . '</a>
        </p>';

    return _emailWrapper('#3D6A8A', '&#9989;', 'Verify Your Email', $body);
}
?>
