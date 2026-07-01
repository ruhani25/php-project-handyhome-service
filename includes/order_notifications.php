<?php
require_once 'config.php';
require_once 'mailer.php';

/**
 * Sends an email notification to the customer when their order status changes.
 * 
 * @param mysqli $conn The database connection
 * @param int $order_id The ID of the order
 * @param string $new_status The new status ('confirmed', 'completed', etc.)
 * @return bool True if email was sent, false otherwise
 */
function send_order_status_email($conn, $order_id, $new_status) {
    $order_id = (int)$order_id;
    
    $query = "SELECT o.order_number, o.total_amount, s.title as service_name, 
                     c.full_name as customer_name, c.email as customer_email, 
                     p.full_name as provider_name 
              FROM orders o
              JOIN users c ON o.customer_id = c.id
              JOIN services s ON o.service_id = s.id
              JOIN users p ON o.provider_id = p.id
              WHERE o.id = $order_id";
              
    $result = mysqli_query($conn, $query);
    if (!$result || mysqli_num_rows($result) === 0) {
        return false;
    }
    
    $order = mysqli_fetch_assoc($result);
    $subject = '';
    $message = '';
    
    if ($new_status === 'confirmed') {
        $subject = "Order Confirmed - " . SITE_NAME;
        $message = "
            <h2 style='color: #4F46E5;'>Good news, {$order['customer_name']}!</h2>
            <p>Your order <strong>#{$order['order_number']}</strong> for <strong>{$order['service_name']}</strong> has been confirmed by {$order['provider_name']}.</p>
            <p>The provider will arrive at the scheduled location to deliver your service.</p>
            <p>Total Amount: <strong>৳" . number_format($order['total_amount'], 0) . "</strong></p>
            <br>
            <p>Thank you for using " . SITE_NAME . "!</p>
        ";
    } elseif ($new_status === 'completed') {
        $subject = "Order Completed - " . SITE_NAME;
        $message = "
            <h2 style='color: #10B981;'>Order Completed!</h2>
            <p>Hi {$order['customer_name']},</p>
            <p>Your order <strong>#{$order['order_number']}</strong> for <strong>{$order['service_name']}</strong> has been marked as successfully completed by {$order['provider_name']}.</p>
            <p>Please log in to your dashboard to rate the service and leave a review for the provider!</p>
            <br>
            <p>Thank you for using " . SITE_NAME . "!</p>
        ";
    }
    
    if (!empty($subject) && !empty($message)) {
        $html_message = "<html><body style='font-family: Arial, sans-serif; color: #333; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>{$message}</body></html>";
        return send_email($order['customer_email'], $subject, $html_message);
    }
    
    return false;
}
?>