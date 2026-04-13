<?php

/**
 * ------------------------------------------------------------
 * File: MailService.php
 * Description:
 *   Handles sending emails using PHPMailer.
 *
 * Purpose:
 *   Provides a centralized and reusable email service.
 *
 * Usage:
 *   MailService::send($to, $subject, $body);
 *
 * Notes:
 *   - Uses SMTP configuration from config/mail.php
 * ------------------------------------------------------------
 */

namespace Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailService
{
    public static function send($to, $subject, $body)
    {
        $mailConfig = config('mail');

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $mailConfig['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $mailConfig['username'];
            $mail->Password = $mailConfig['password'];
            $mail->SMTPSecure = $mailConfig['encryption'];
            $mail->Port = $mailConfig['port'];

            $mail->setFrom(
                $mailConfig['from']['address'],
                $mailConfig['from']['name']
            );

            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;

            $mail->send();

            return true;

        } catch (Exception $e) {
            // TEMP: surface error during development
            if (config('app.env') === 'local') {
                die("Mail error: " . $mail->ErrorInfo);
            }

            return false;
        }
    }
}