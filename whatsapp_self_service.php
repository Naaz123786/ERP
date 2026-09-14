<?php
/**
 * ERP SOFTWARE v4.0 PRO - Interactive WhatsApp UPI Pay & Self-Service Bot
 * File: whatsapp_self_service.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

class WhatsAppSelfServiceBot {
    private $pdo;
    private $companyId;

    public function __construct($pdo, $companyId) {
        $this->pdo = $pdo;
        $this->companyId = $companyId;
    }

    /**
     * Generate Razorpay UPI Pay Link / QR payload
     */
    public function generateUpiPayLink($invoiceId, $amount, $customerName, $phone) {
        $upiVpa = "erpsoftware@razorpay"; // Default company VPA handle
        $payUrl = "upi://pay?pa={$upiVpa}&pn=" . urlencode("ERP Software Sales") . "&am={$amount}&cu=INR&tn=" . urlencode("Invoice #" . $invoiceId);
        
        // Generate Google Chart API QR Code for instant scanning
        $qrCodeUrl = "https://chart.googleapis.com/chart?chs=250x250&cht=qr&chl=" . urlencode($payUrl);

        return [
            'upi_vpa' => $upiVpa,
            'pay_url' => $payUrl,
            'qr_code_url' => $qrCodeUrl
        ];
    }

    /**
     * Format WhatsApp Interactive Message Payload
     */
    public function buildWhatsAppInvoiceMessage($invoiceId, $invoiceNo, $amount, $customerName, $phone, $pdfUrl = null) {
        $upiData = $this->generateUpiPayLink($invoiceId, $amount, $customerName, $phone);

        $msg = "🧾 *ERP SOFTWARE - INVOICE NOTIFICATION*\n";
        $msg .= "----------------------------------------\n";
        $msg .= "Hello *{$customerName}*,\n";
        $msg .= "Thank you for your business! Your invoice *#{$invoiceNo}* is ready.\n\n";
        $msg .= "💰 *Total Amount:* ₹" . number_format($amount, 2) . "\n";
        $msg .= "📅 *Date:* " . date('d-M-Y') . "\n\n";
        $msg .= "🚀 *1-Click Instant UPI Payment Link:*\n";
        $msg .= "👉 " . $upiData['pay_url'] . "\n\n";
        if ($pdfUrl) {
            $msg .= "📄 *Download PDF Invoice:*\n";
            $msg .= "👉 {$pdfUrl}\n\n";
        }
        $msg .= "_Reply 'LEDGER' to get your full account statement instantly._";

        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($cleanPhone) === 10) {
            $cleanPhone = '91' . $cleanPhone;
        }

        $waDirectUrl = "https://api.whatsapp.com/send?phone={$cleanPhone}&text=" . urlencode($msg);

        return [
            'raw_phone' => $phone,
            'formatted_phone' => $cleanPhone,
            'message_text' => $msg,
            'wa_click_to_chat_url' => $waDirectUrl,
            'qr_code_url' => $upiData['qr_code_url']
        ];
    }
}
