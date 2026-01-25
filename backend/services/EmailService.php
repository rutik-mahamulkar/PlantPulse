<?php
/**
 * Email Service using PHPMailer
 */

// Load PHPMailer
$phpmailerAvailable = false;
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
    $phpmailerAvailable = class_exists('PHPMailer\PHPMailer\PHPMailer');
}
define('PHPMAILER_AVAILABLE', $phpmailerAvailable);

class EmailService {
    private static $from;
    private static $fromName;
    private static $usePHPMailer = false;

    public static function init() {
        self::$from = SMTP_FROM_EMAIL;
        self::$fromName = SMTP_FROM_NAME;
        self::$usePHPMailer = PHPMAILER_AVAILABLE && !empty(SMTP_HOST) && !empty(SMTP_USERNAME);
    }

    /**
     * Send email using PHPMailer
     */
    public static function send($to, $subject, $body, $isHtml = true) {
        self::init();

        if (!self::$usePHPMailer) {
            error_log("PHPMailer not configured properly. SMTP_HOST: " . SMTP_HOST . ", SMTP_USERNAME: " . SMTP_USERNAME);
            return false;
        }

        $result = self::sendWithPHPMailer($to, $subject, $body, $isHtml);
        if (!$result) {
            error_log("Email sending failed to: " . $to);
        }
        return $result;
    }

    /**
     * Send email using PHPMailer
     */
    private static function sendWithPHPMailer($to, $subject, $body, $isHtml = true) {
        try {
            $phpmailerClass = 'PHPMailer\PHPMailer\PHPMailer';
            $mail = new $phpmailerClass(true);

            // Server settings
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = 'tls';
            $mail->Port = SMTP_PORT;

            // Recipients
            $mail->setFrom(self::$from, self::$fromName);
            $mail->addAddress($to);

            // Content
            $mail->isHTML($isHtml);
            $mail->Subject = $subject;
            $mail->Body = $body;
            
            if ($isHtml) {
                $mail->AltBody = strip_tags($body);
            }

            $mail->send();
            return true;

        } catch (\Exception $e) {
            error_log("PHPMailer Error: " . (isset($mail) ? $mail->ErrorInfo : $e->getMessage()));
            return false;
        }
    }

    /**
     * Send welcome email
     */
    public static function sendWelcomeEmail($to, $username) {
        $subject = 'Welcome to ' . APP_NAME;
        $body = "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <h2>Welcome to PlantPulse, {$username}!</h2>
            <p>Thank you for registering with us.</p>
            <p>Start exploring our plant collection and grow your green space!</p>
            <p>Best regards,<br>PlantPulse Team</p>
        </body>
        </html>
        ";

        return self::send($to, $subject, $body);
    }

    /**
     * Send password reset email
     */
    public static function sendPasswordReset($to, $resetLink) {
        $subject = 'Password Reset Request - ' . APP_NAME;
        $body = "
        <html>
        <body style='font-family: Arial, sans-serif;'>
            <h2>Password Reset Request</h2>
            <p>You requested to reset your password.</p>
            <p>Click the link below to reset your password:</p>
            <p><a href='{$resetLink}' style='background: #2d5016; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>Reset Password</a></p>
            <p>This link will expire in 1 hour.</p>
            <p>If you didn't request this, please ignore this email.</p>
            <p>Best regards,<br>PlantPulse Team</p>
        </body>
        </html>
        ";

        return self::send($to, $subject, $body);
    }

    /**
     * Send COD order confirmation email
     */
    public static function sendCODOrderConfirmation($to, $orderData) {
        $subject = 'Order Confirmed - ' . $orderData['order_id'] . ' - ' . APP_NAME;
        $body = self::getOrderConfirmationTemplate($orderData, 'cod');
        return self::send($to, $subject, $body);
    }

    /**
     * Send online payment pending email
     */
    public static function sendPaymentPendingEmail($to, $orderData) {
        $subject = 'Payment Verification Pending - ' . $orderData['order_id'] . ' - ' . APP_NAME;
        $body = self::getPaymentPendingTemplate($orderData);
        return self::send($to, $subject, $body);
    }

    /**
     * Send payment approved and order confirmed email
     */
    public static function sendPaymentApprovedEmail($to, $orderData) {
        $subject = 'Payment Received & Order Confirmed - ' . $orderData['order_id'] . ' - ' . APP_NAME;
        $body = self::getOrderConfirmationTemplate($orderData, 'online');
        return self::send($to, $subject, $body);
    }

    /**
     * Get order confirmation email template
     */
    private static function getOrderConfirmationTemplate($orderData, $paymentType) {
        $orderItems = $orderData['items'] ?? [];
        $itemsHtml = '';
        
        foreach ($orderItems as $item) {
            $itemsHtml .= "
                <tr>
                    <td style='padding: 12px; border-bottom: 1px solid #e0e0e0;'>{$item['plant_name']}</td>
                    <td style='padding: 12px; border-bottom: 1px solid #e0e0e0; text-align: center;'>{$item['quantity']}</td>
                    <td style='padding: 12px; border-bottom: 1px solid #e0e0e0; text-align: right;'>₹" . number_format($item['price'], 2) . "</td>
                    <td style='padding: 12px; border-bottom: 1px solid #e0e0e0; text-align: right;'>₹" . number_format($item['quantity'] * $item['price'], 2) . "</td>
                </tr>
            ";
        }

        $paymentMethodText = $paymentType === 'cod' ? 'Cash on Delivery (COD)' : 'Online Payment (UPI)';
        $paymentNote = $paymentType === 'cod' 
            ? '<p style="background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;"><strong>Payment Method:</strong> Cash on Delivery<br>Please keep the exact amount ready for payment upon delivery.</p>'
            : '<p style="background: #d1e7dd; padding: 15px; border-radius: 8px; border-left: 4px solid #4CAF50;"><strong>Payment Status:</strong> Payment Received<br>Your payment has been verified and confirmed.</p>';

        return "
        <html>
        <head>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; background: #ffffff; }
                .header { background: linear-gradient(135deg, #2d5016 0%, #4CAF50 100%); color: white; padding: 30px; text-align: center; }
                .content { padding: 30px; }
                .order-details { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .footer { background: #f0f0f0; padding: 20px; text-align: center; font-size: 12px; color: #666; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th { background: #2d5016; color: white; padding: 12px; text-align: left; }
                .total-row { font-weight: bold; font-size: 1.2em; background: #e8f5e9; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1 style='margin: 0; font-size: 2em;'>🌱 PlantPulse</h1>
                    <p style='margin: 10px 0 0 0; font-size: 1.2em;'>Order Confirmed!</p>
                </div>
                
                <div class='content'>
                    <h2 style='color: #2d5016;'>Thank you for your order!</h2>
                    <p>Hi {$orderData['customer_name']},</p>
                    <p>Your order has been confirmed and is being processed. We'll notify you once it's shipped.</p>
                    
                    <div class='order-details'>
                        <h3 style='color: #2d5016; margin-top: 0;'>Order Details</h3>
                        <p><strong>Order ID:</strong> {$orderData['order_id']}</p>
                        <p><strong>Order Date:</strong> " . date('F d, Y', strtotime($orderData['created_at'])) . "</p>
                        <p><strong>Total Amount:</strong> ₹" . number_format($orderData['total_amount'], 2) . "</p>
                    </div>
                    
                    {$paymentNote}
                    
                    <h3 style='color: #2d5016;'>Order Items</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Plant Name</th>
                                <th style='text-align: center;'>Quantity</th>
                                <th style='text-align: right;'>Price</th>
                                <th style='text-align: right;'>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            {$itemsHtml}
                            <tr class='total-row'>
                                <td colspan='3' style='padding: 15px; text-align: right;'>Total Amount:</td>
                                <td style='padding: 15px; text-align: right;'>₹" . number_format($orderData['total_amount'], 2) . "</td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <div style='background: #e8f5e9; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                        <h3 style='color: #2d5016; margin-top: 0;'>Shipping Address</h3>
                        <p style='margin: 5px 0;'>{$orderData['shipping_address']}</p>
                    </div>
                    
                    <p style='margin-top: 30px;'>You can track your order status anytime by visiting your account.</p>
                    <p style='text-align: center; margin: 30px 0;'>
                        <a href='" . APP_URL . "/frontend/user/orders.html' style='background: #2d5016; color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; display: inline-block;'>View Order</a>
                    </p>
                </div>
                
                <div class='footer'>
                    <p><strong>PlantPulse</strong></p>
                    <p>Satara, Maharashtra, India</p>
                    <p>Phone: +91 84596 27009</p>
                    <p>Email: rutikmahamulkar74@gmail.com</p>
                    <p style='margin-top: 15px;'>© " . date('Y') . " PlantPulse. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    /**
     * Get payment pending email template
     */
    private static function getPaymentPendingTemplate($orderData) {
        return "
        <html>
        <head>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; background: #ffffff; }
                .header { background: linear-gradient(135deg, #2d5016 0%, #4CAF50 100%); color: white; padding: 30px; text-align: center; }
                .content { padding: 30px; }
                .footer { background: #f0f0f0; padding: 20px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1 style='margin: 0; font-size: 2em;'>🌱 PlantPulse</h1>
                    <p style='margin: 10px 0 0 0; font-size: 1.2em;'>Payment Verification Pending</p>
                </div>
                
                <div class='content'>
                    <h2 style='color: #2d5016;'>Thank you for your order!</h2>
                    <p>Hi {$orderData['customer_name']},</p>
                    <p>We have received your order and are currently verifying your payment.</p>
                    
                    <div style='background: #fff3cd; padding: 20px; border-radius: 8px; border-left: 4px solid #ffc107; margin: 20px 0;'>
                        <h3 style='color: #856404; margin-top: 0;'>⏳ Payment Verification in Progress</h3>
                        <p style='margin: 5px 0;'><strong>Order ID:</strong> {$orderData['order_id']}</p>
                        <p style='margin: 5px 0;'><strong>Amount:</strong> ₹" . number_format($orderData['total_amount'], 2) . "</p>
                        <p style='margin: 5px 0;'><strong>Payment Method:</strong> Online Payment (UPI)</p>
                        <p style='margin-top: 15px;'>Our team is verifying your payment. You will receive a confirmation email once the payment is approved.</p>
                    </div>
                    
                    <div style='background: #d1ecf1; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                        <h3 style='color: #0c5460; margin-top: 0;'>What happens next?</h3>
                        <ol style='margin: 10px 0; padding-left: 20px;'>
                            <li>Our team verifies your payment (usually within 24 hours)</li>
                            <li>You'll receive an order confirmation email</li>
                            <li>Your order will be processed and shipped</li>
                            <li>You'll receive tracking information</li>
                        </ol>
                    </div>
                    
                    <p>If you have any questions, please don't hesitate to contact us.</p>
                    
                    <p style='text-align: center; margin: 30px 0;'>
                        <a href='" . APP_URL . "/frontend/user/orders.html' style='background: #2d5016; color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; display: inline-block;'>View Order Status</a>
                    </p>
                </div>
                
                <div class='footer'>
                    <p><strong>PlantPulse</strong></p>
                    <p>Satara, Maharashtra, India</p>
                    <p>Phone: +91 84596 27009</p>
                    <p>Email: rutikmahamulkar74@gmail.com</p>
                    <p style='margin-top: 15px;'>© " . date('Y') . " PlantPulse. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    /**
     * Send payment rejection email
     */
    public static function sendPaymentRejectedEmail($to, $orderData, $rejectionReason) {
        $subject = 'Payment Rejected - ' . $orderData['order_id'] . ' - ' . APP_NAME;
        $body = self::getPaymentRejectionTemplate($orderData, $rejectionReason);
        return self::send($to, $subject, $body);
    }

    /**
     * Get payment rejection email template
     */
    private static function getPaymentRejectionTemplate($orderData, $rejectionReason) {
        return "
        <html>
        <head>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; background: #ffffff; }
                .header { background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 30px; text-align: center; }
                .content { padding: 30px; }
                .footer { background: #f0f0f0; padding: 20px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1 style='margin: 0; font-size: 2em;'>🌱 PlantPulse</h1>
                    <p style='margin: 10px 0 0 0; font-size: 1.2em;'>Payment Verification Failed</p>
                </div>
                
                <div class='content'>
                    <h2 style='color: #dc3545;'>Payment Could Not Be Verified</h2>
                    <p>Hi {$orderData['customer_name']},</p>
                    <p>We regret to inform you that we could not verify your payment for the following order:</p>
                    
                    <div style='background: #f8d7da; padding: 20px; border-radius: 8px; border-left: 4px solid #dc3545; margin: 20px 0;'>
                        <h3 style='color: #721c24; margin-top: 0;'>❌ Payment Rejected</h3>
                        <p style='margin: 5px 0;'><strong>Order ID:</strong> {$orderData['order_id']}</p>
                        <p style='margin: 5px 0;'><strong>Amount:</strong> ₹" . number_format($orderData['total_amount'], 2) . "</p>
                        <p style='margin: 5px 0;'><strong>Payment Method:</strong> Online Payment (UPI)</p>
                    </div>
                    
                    <div style='background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                        <h3 style='color: #856404; margin-top: 0;'>Reason for Rejection:</h3>
                        <p style='margin: 5px 0; font-size: 1.1em;'>{$rejectionReason}</p>
                    </div>
                    
                    <div style='background: #d1ecf1; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                        <h3 style='color: #0c5460; margin-top: 0;'>What should you do next?</h3>
                        <ol style='margin: 10px 0; padding-left: 20px;'>
                            <li>Check if the payment was deducted from your account</li>
                            <li>If deducted, contact us with your transaction details</li>
                            <li>If not deducted, you can place a new order</li>
                            <li>For any queries, reach out to our support team</li>
                        </ol>
                    </div>
                    
                    <p>We apologize for any inconvenience caused. If you believe this is an error, please contact us immediately with your payment proof.</p>
                    
                    <p style='text-align: center; margin: 30px 0;'>
                        <a href='" . APP_URL . "/frontend/user/orders.html' style='background: #2d5016; color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; display: inline-block;'>View Orders</a>
                    </p>
                </div>
                
                <div class='footer'>
                    <p><strong>PlantPulse Support</strong></p>
                    <p>Satara, Maharashtra, India</p>
                    <p>Phone: +91 84596 27009</p>
                    <p>Email: rutikmahamulkar74@gmail.com</p>
                    <p style='margin-top: 15px;'>© " . date('Y') . " PlantPulse. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    /**
     * Check if email service is configured
     */
    public static function isConfigured() {
        self::init();
        return self::$usePHPMailer;
    }
}
