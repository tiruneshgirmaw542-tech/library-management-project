<?php
// SMS Notification System for Ginba Hotel

class SMSNotifier {
    private $apiKey;
    private $apiSecret;
    private $senderId;

    public function __construct() {
        // Configure SMS gateway settings
        // For production, use services like Twilio, Africa's Talking, etc.
        $this->apiKey = 'your_api_key_here';
        $this->apiSecret = 'your_api_secret_here';
        $this->senderId = 'GINBAHOTEL';
    }

    /**
     * Send SMS notification
     * @param string $phone Phone number
     * @param string $message Message content
     * @return bool Success status
     */
    public function sendSMS($phone, $message) {
        // Clean phone number
        $phone = $this->cleanPhoneNumber($phone);

        if (empty($phone) || empty($message)) {
            return false;
        }

        // Log the SMS attempt
        $this->logSMS($phone, $message);

        // For demo purposes, we'll simulate SMS sending
        // In production, replace with actual SMS API integration

        // Example integration with Africa's Talking (popular in Africa)
        /*
        $url = 'https://api.africastalking.com/version1/messaging';
        $data = [
            'username' => $this->apiKey,
            'to' => $phone,
            'message' => $message,
            'from' => $this->senderId
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apiKey: ' . $this->apiSecret,
            'Content-Type: application/x-www-form-urlencoded'
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        $result = json_decode($response, true);
        return isset($result['SMSMessageData']['Recipients'][0]['status']) &&
               $result['SMSMessageData']['Recipients'][0]['status'] === 'Success';
        */

        // For demo, just return true and log
        error_log("SMS sent to $phone: $message");
        return true;
    }

    /**
     * Send booking confirmation SMS
     */
    public function sendBookingConfirmation($phone, $bookingDetails) {
        $message = "🎉 Booking Confirmed! " . $bookingDetails['room_type'] .
                  " from " . $bookingDetails['check_in'] . " to " . $bookingDetails['check_out'] .
                  ". Total: $" . number_format($bookingDetails['total_amount'], 2) .
                  ". Welcome to Ginba Hotel! 🏨";

        return $this->sendSMS($phone, $message);
    }

    /**
     * Send food order confirmation SMS
     */
    public function sendFoodOrderConfirmation($phone, $orderDetails) {
        $message = "🍽️ Food Order Confirmed! Your order #" . $orderDetails['order_id'] .
                  " totaling $" . number_format($orderDetails['total_amount'], 2) .
                  " is being prepared. Estimated delivery: 30-45 mins.";

        return $this->sendSMS($phone, $message);
    }

    /**
     * Send combined booking confirmation SMS
     */
    public function sendCombinedBookingConfirmation($phone, $bookingDetails) {
        $message = "🏨🎉 Combined Booking Confirmed! Room: " . $bookingDetails['room_type'] .
                  " (" . $bookingDetails['check_in'] . " to " . $bookingDetails['check_out'] . ")" .
                  " + Food Order. Total: $" . number_format($bookingDetails['total_amount'], 2) .
                  ". SMS confirmations sent for both services. Welcome to Ginba Hotel!";

        return $this->sendSMS($phone, $message);
    }

    /**
     * Send payment confirmation SMS
     */
    public function sendPaymentConfirmation($phone, $paymentDetails) {
        $message = "💳 Payment Confirmed! Amount: $" . number_format($paymentDetails['amount'], 2) .
                  " via " . $paymentDetails['payment_method'] .
                  ". Transaction ID: " . $paymentDetails['transaction_id'] .
                  ". Thank you for choosing Ginba Hotel!";

        return $this->sendSMS($phone, $message);
    }

    /**
     * Clean and format phone number
     */
    private function cleanPhoneNumber($phone) {
        // Remove all non-numeric characters
        $phone = preg_replace('/\D/', '', $phone);

        // Add country code if missing (assuming Ethiopia +251)
        if (strlen($phone) === 9 && substr($phone, 0, 1) === '9') {
            $phone = '251' . $phone;
        } elseif (strlen($phone) === 10 && substr($phone, 0, 2) === '09') {
            $phone = '251' . substr($phone, 1);
        }

        return $phone;
    }

    /**
     * Log SMS activities
     */
    private function logSMS($phone, $message) {
        $log_file = __DIR__ . '/logs/sms_notifications.log';

        // Create logs directory if it doesn't exist
        if (!is_dir(__DIR__ . '/logs')) {
            mkdir(__DIR__ . '/logs', 0755, true);
        }

        $log_entry = sprintf(
            "[%s] Phone: %s | Message: %s\n",
            date('Y-m-d H:i:s'),
            $phone,
            substr($message, 0, 100) . (strlen($message) > 100 ? '...' : '')
        );

        file_put_contents($log_file, $log_entry, FILE_APPEND);
    }

    /**
     * Get SMS delivery status (if supported by gateway)
     */
    public function getDeliveryStatus($messageId) {
        // Implementation depends on SMS gateway
        // Return mock status for demo
        return 'delivered';
    }
}

// Global function for easy access
function sendSMSNotification($phone, $message) {
    $sms = new SMSNotifier();
    return $sms->sendSMS($phone, $message);
}

function sendBookingConfirmationSMS($phone, $bookingDetails) {
    $sms = new SMSNotifier();
    return $sms->sendBookingConfirmation($phone, $bookingDetails);
}

function sendFoodOrderConfirmationSMS($phone, $orderDetails) {
    $sms = new SMSNotifier();
    return $sms->sendFoodOrderConfirmation($phone, $orderDetails);
}

function sendCombinedBookingConfirmationSMS($phone, $bookingDetails) {
    $sms = new SMSNotifier();
    return $sms->sendCombinedBookingConfirmation($phone, $bookingDetails);
}

function sendPaymentConfirmationSMS($phone, $paymentDetails) {
    $sms = new SMSNotifier();
    return $sms->sendPaymentConfirmation($phone, $paymentDetails);
}
?>