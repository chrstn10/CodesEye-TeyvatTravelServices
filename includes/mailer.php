<?php
/**
 * Outgoing email (PHPMailer over SMTP, settings in config.php) and the
 * branded layout shared by every email the site sends.
 *
 * The Composer libraries in vendor/ are loaded only when a PDF or an email
 * is needed, so the rest of the site keeps working if they are missing.
 */
defined('PH_APP') or exit('No direct access.');

/** Loads vendor/autoload.php once. Returns false (and logs it) when the libraries are missing. */
function load_vendor(): bool
{
    static $ok = null;
    if ($ok === null) {
        $file = dirname(__DIR__) . '/vendor/autoload.php';
        $ok = is_file($file);
        if ($ok) {
            require_once $file;
        } else {
            error_log('[Primordial Haven] vendor/autoload.php is missing: invoice PDFs and emails are unavailable.');
        }
    }
    return $ok;
}

/**
 * Sends one HTML email with a plain-text version. $attachments maps file
 * names to file contents. Returns false and logs the reason on any failure;
 * it never throws, so a mail problem cannot break the page that sent it.
 */
function send_mail(string $toEmail, string $toName, string $subject, string $html, string $text, array $attachments = []): bool
{
    if (!MAIL_ENABLED || !load_vendor()) {
        return false;
    }
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = MAIL_HOST;
        $mail->Port = MAIL_PORT;
        $mail->SMTPAuth = MAIL_USERNAME !== '';
        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_PASSWORD;
        if (MAIL_ENCRYPTION !== '') {
            $mail->SMTPSecure = MAIL_ENCRYPTION;
        } else {
            $mail->SMTPAutoTLS = false;
        }
        $mail->Timeout = 10; // PHPMailer's default is 5 minutes, far too long for a page request
        $mail->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body = $html;
        $mail->AltBody = $text;
        foreach ($attachments as $name => $bytes) {
            $mail->addStringAttachment($bytes, $name);
        }
        $mail->send();
        return true;
    } catch (Throwable $ex) {
        error_log('[Primordial Haven] Email "' . $subject . '" to ' . $toEmail . ' failed: ' . ($mail->ErrorInfo ?: $ex->getMessage()));
        return false;
    }
}

/** Absolute link to a page of the site, for emails. */
function app_link(string $path): string
{
    return APP_URL . ltrim($path, '/');
}

/**
 * Wraps email content in the Primordial Haven layout: a cream page, a white
 * card with a gold rule in the nation's colour, and the office footer.
 * Tables and inline styles only, because email clients ignore most CSS.
 * $bodyHtml must already be escaped.
 */
function email_layout(string $heading, string $bodyHtml, string $accent = '#c9962c'): string
{
    $accent = preg_match('/^#[0-9a-f]{6}$/i', $accent) ? $accent : '#c9962c';
    $serif = "Georgia, 'Times New Roman', serif";
    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . e($heading) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#faf7f0;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf7f0;"><tr><td align="center" style="padding:28px 12px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e4dbc7;border-top:5px solid ' . $accent . ';border-radius:10px;">'
        . '<tr><td style="padding:26px 28px 6px;font-family:' . $serif . ';font-size:15px;color:#b9820a;">Primordial Haven</td></tr>'
        . '<tr><td style="padding:0 28px;font-family:' . $serif . ';font-size:23px;line-height:1.3;color:#2b2620;">' . e($heading) . '</td></tr>'
        . '<tr><td style="padding:14px 28px 26px;font-family:' . $serif . ';font-size:15px;line-height:1.65;color:#423b30;">' . $bodyHtml . '</td></tr>'
        . '</table>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;"><tr><td style="padding:16px 28px;font-family:' . $serif . ';font-size:12px;line-height:1.6;color:#7a7163;">'
        . 'Primordial Haven, Teyvat Travel Services<br>Mondstadt Office, Springvale Road, near the City Gates<br>Monday to Saturday, 9:00 AM to 6:00 PM'
        . '</td></tr></table>'
        . '</td></tr></table></body></html>';
}

/** A gold call-to-action button for emails. */
function email_button(string $label, string $href): string
{
    return '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:18px 0 4px;"><tr>'
        . '<td style="background:#f0b429;border-radius:999px;">'
        . '<a href="' . e($href) . '" style="display:inline-block;padding:11px 24px;font-family:Georgia, serif;font-size:15px;font-weight:bold;color:#2b2620;text-decoration:none;">' . e($label) . '</a>'
        . '</td></tr></table>';
}
