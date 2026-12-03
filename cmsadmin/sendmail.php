
<?php
/**
 * This example shows making an SMTP connection with authentication.
 */

//SMTP needs accurate times, and the PHP time zone MUST be set
//This should be done in your php.ini, but this is how to do it if you don't have access to that
date_default_timezone_set('Asia/Kolkata');

 require '../mailer/PHPMailerAutoload.php';

//Create a new PHPMailer instance
$mail = new PHPMailer;
//Tell PHPMailer to use SMTP
$mail->isSMTP();
//Enable SMTP debugging
// 0 = off (for production use)
// 1 = client messages
// 2 = client and server messages
$mail->SMTPDebug = 2;

//Ask for HTML-friendly debug output
$mail->Debugoutput = 'html';

//Set the hostname of the mail server
$mail->Host = "mail.smtp2go.com";

//Set the SMTP port number - likely to be 25, 465 or 587
$mail->Port = 2525;

//Whether to use SMTP authentication
$mail->SMTPAuth = true;

//Username to use for SMTP authentication
$mail->Username = "REMOVED-rotate-this-credential";

//Password to use for SMTP authentication
$mail->Password = "REMOVED-rotate-this-credential";

$mail->SMTPSecure = 'tls';

//Set who the message is to be sent from
$mail->setFrom('welcome@upwardint.com', 'Upward International');
//Set an alternative reply-to address
$mail->addReplyTo('welcome@upwardint.com', 'Upward International');
//Set who the message is to be sent to
$mail->addAddress('shivam.php@maxtratechnologies.net', 'Upward International');
//Set the subject line
$mail->Subject = 'Email testing';
//Read an HTML message body from an external file, convert referenced images to embedded,
//convert HTML into a basic plain-text alternative body
// $mail->msgHTML(file_get_contents('contents.html'), dirname(__FILE__));
//Replace the plain text body with one created manually
$mail->Body = 'This is mail testing from .'.$_SERVER['HTTP_HOST'];
//Attach an image file

// $mail->addAttachment('1478858712main_Contrat de distribution.pdf');

//send the message, check for errors
if (!$mail->send()) {
    echo "Mailer Error: " . $mail->ErrorInfo;
} else {
    echo "Message sent!";
}