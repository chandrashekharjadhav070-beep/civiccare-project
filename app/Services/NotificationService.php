<?php

namespace App\Services;

use App\Models\AdminNotification;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function notifyAdminsOnNewComplaint(Complaint $complaint): array
    {
        $complaintLoc = strtolower(trim((string) ($complaint->location ?? '')));
        $allAdmins = User::where('role', 'admin')->get();

        $matchedAdmins = $allAdmins->filter(function ($admin) use ($complaint, $complaintLoc) {
            $dept = $admin->department ?? 'All';
            $deptMatch = ($dept === 'All') || (strcasecmp($dept, (string) $complaint->category_name) === 0);
            if (!$deptMatch) {
                return false;
            }
            return $this->adminMatchesLocation($admin, $complaintLoc);
        });

        if ($matchedAdmins->isEmpty()) {
            $matchedAdmins = $allAdmins->filter(fn ($admin) => $admin->isSuperAdmin());
        }

        $recipientEmails = $matchedAdmins->pluck('email')
            ->filter(function ($e) {
                $e = strtolower(trim((string) $e));
                return $e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL) && !str_ends_with($e, '.local');
            })
            ->unique()
            ->values()
            ->all();

        if (empty($recipientEmails)) {
            $fallbackEmail = strtolower(trim((string) env('ADMIN_NOTIFY_EMAIL', env('MAIL_USERNAME', ''))));
            if ($fallbackEmail !== '' && filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL) && !str_ends_with($fallbackEmail, '.local')) {
                $recipientEmails[] = $fallbackEmail;
            }
        }

        $emailSent = false;
        $smsSent = false;

        if (!empty($recipientEmails)) {
            $appUrl = rtrim((string) config('app.url', 'https://civiccare-project.onrender.com'), '/');
            $complaintUrl = $appUrl . '/complaints/' . (string) $complaint->_id;
            $attachCount = is_array($complaint->attachments) ? count($complaint->attachments) : 0;

            $subject = "[CivicCare] New {$complaint->priority} Complaint ({$complaint->tracking_id}) in {$complaint->location}";
            $html = "<div style='font-family:Arial,sans-serif;max-width:620px;margin:0 auto;border:1px solid #d1d5db;border-radius:8px;overflow:hidden;'>"
                . "<div style='background:#1a365d;color:#ffffff;padding:18px 22px;'>"
                . "<h2 style='margin:0;font-size:18px;'>New Local Civic Complaint Submitted</h2>"
                . "<p style='margin:4px 0 0;font-size:13px;color:#cbd5e1;'>CivicCare Portal &bull; Location-Matched Admin Alert</p>"
                . "</div>"
                . "<div style='padding:20px 22px;color:#111827;font-size:14px;line-height:1.5;'>"
                . "<p style='margin-top:0;'><strong>Tracking ID:</strong> <code>" . e($complaint->tracking_id) . "</code></p>"
                . "<table style='width:100%;border-collapse:collapse;margin:12px 0;'>"
                . "<tr><td style='padding:6px 0;color:#4b5563;width:140px;'><strong>Location:</strong></td><td><strong>" . e($complaint->location) . "</strong></td></tr>"
                . "<tr><td style='padding:6px 0;color:#4b5563;'><strong>Citizen:</strong></td><td>" . e($complaint->user_name) . "</td></tr>"
                . "<tr><td style='padding:6px 0;color:#4b5563;'><strong>Title:</strong></td><td>" . e($complaint->title) . "</td></tr>"
                . "<tr><td style='padding:6px 0;color:#4b5563;'><strong>Category:</strong></td><td>" . e($complaint->category_name) . "</td></tr>"
                . "<tr><td style='padding:6px 0;color:#4b5563;'><strong>Priority:</strong></td><td>" . e($complaint->priority) . "</td></tr>"
                . "<tr><td style='padding:6px 0;color:#4b5563;'><strong>Evidence:</strong></td><td>{$attachCount} photo/video file(s)</td></tr>"
                . "</table>"
                . "<p><strong>Description:</strong><br>" . nl2br(e($complaint->description)) . "</p>"
                . "<p style='margin-top:18px;'><a href='{$complaintUrl}' style='display:inline-block;background:#2563eb;color:#ffffff;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold;'>Review Complaint in Portal</a></p>"
                . "</div></div>";

            $emailSent = $this->sendEmail($recipientEmails, $subject, $html);
        }

        // Optional SMS Text Alert via Twilio REST API
        $twilioSid = env('TWILIO_SID');
        $twilioToken = env('TWILIO_TOKEN');
        $twilioFrom = env('TWILIO_FROM');
        $adminPhones = $matchedAdmins->pluck('phone')->filter()->unique()->values()->all();
        if (empty($adminPhones) && env('ADMIN_NOTIFY_PHONE')) {
            $adminPhones[] = env('ADMIN_NOTIFY_PHONE');
        }

        if (!empty($twilioSid) && !empty($twilioToken) && !empty($twilioFrom) && !empty($adminPhones)) {
            $smsBody = "CivicCare Alert: New {$complaint->priority} complaint {$complaint->tracking_id} ({$complaint->category_name}) at {$complaint->location} by {$complaint->user_name}.";
            foreach ($adminPhones as $phone) {
                try {
                    $resp = Http::withBasicAuth($twilioSid, $twilioToken)
                        ->asForm()
                        ->timeout(8)
                        ->post("https://api.twilio.com/2010-04-01/Accounts/{$twilioSid}/Messages.json", [
                            'From' => $twilioFrom,
                            'To' => $phone,
                            'Body' => $smsBody,
                        ]);
                    if ($resp->successful()) {
                        $smsSent = true;
                    }
                } catch (\Throwable $e) {
                    Log::warning('Admin SMS notification failed: ' . $e->getMessage());
                }
            }
        }

        try {
            AdminNotification::create([
                'complaint_id' => (string) $complaint->_id,
                'tracking_id' => (string) $complaint->tracking_id,
                'title' => (string) $complaint->title,
                'category_name' => (string) $complaint->category_name,
                'location' => (string) $complaint->location,
                'priority' => (string) $complaint->priority,
                'citizen_name' => (string) $complaint->user_name,
                'recipients' => $recipientEmails,
                'email_sent' => $emailSent,
                'sms_sent' => $smsSent,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Saving in-app AdminNotification failed: ' . $e->getMessage());
        }

        return [
            'email_sent' => $emailSent,
            'sms_sent' => $smsSent,
            'recipients' => $recipientEmails,
        ];
    }

    public function notifyCitizenOnStatusChange(
        Complaint $complaint,
        string $oldStatus,
        string $newStatus,
        string $remarks,
        string $updatedBy
    ): bool {
        $citizen = User::find((string) $complaint->user_id);
        $citizenEmail = strtolower(trim((string) ($citizen?->email ?? '')));

        if ($citizenEmail === '' || !filter_var($citizenEmail, FILTER_VALIDATE_EMAIL) || str_ends_with($citizenEmail, '.local')) {
            return false;
        }

        $appUrl = rtrim((string) config('app.url', 'https://civiccare-project.onrender.com'), '/');
        $trackUrl = $appUrl . '/track?tracking_id=' . urlencode((string) $complaint->tracking_id);

        $headerBg = match ($newStatus) {
            'Resolved' => '#15803d',
            'Rejected' => '#b91c1c',
            'In Progress' => '#1d4ed8',
            default => '#1a365d',
        };
        $statusEmoji = $newStatus === 'Resolved' ? '&#9989; ' : '';

        $subject = "[CivicCare] Complaint {$complaint->tracking_id} Status Updated to {$newStatus}";
        $html = "<div style='font-family:Arial,sans-serif;max-width:620px;margin:0 auto;border:1px solid #d1d5db;border-radius:8px;overflow:hidden;'>"
            . "<div style='background:{$headerBg};color:#ffffff;padding:18px 22px;'>"
            . "<h2 style='margin:0;font-size:18px;'>{$statusEmoji}Complaint Status Updated: " . e($newStatus) . "</h2>"
            . "<p style='margin:4px 0 0;font-size:13px;color:#e2e8f0;'>CivicCare Municipal Grievance Portal</p>"
            . "</div>"
            . "<div style='padding:20px 22px;color:#111827;font-size:14px;line-height:1.5;'>"
            . "<p style='margin-top:0;'>Hello <strong>" . e($complaint->user_name) . "</strong>,</p>"
            . "<p>The status of your grievance has been updated by the municipal administration.</p>"
            . "<table style='width:100%;border-collapse:collapse;margin:12px 0;'>"
            . "<tr><td style='padding:6px 0;color:#4b5563;width:150px;'><strong>Tracking ID:</strong></td><td><code>" . e($complaint->tracking_id) . "</code></td></tr>"
            . "<tr><td style='padding:6px 0;color:#4b5563;'><strong>Complaint Title:</strong></td><td>" . e($complaint->title) . "</td></tr>"
            . "<tr><td style='padding:6px 0;color:#4b5563;'><strong>Category:</strong></td><td>" . e($complaint->category_name) . "</td></tr>"
            . "<tr><td style='padding:6px 0;color:#4b5563;'><strong>Location:</strong></td><td>" . e($complaint->location) . "</td></tr>"
            . "<tr><td style='padding:6px 0;color:#4b5563;'><strong>Status Change:</strong></td><td>" . e($oldStatus) . " &rarr; <strong>" . e($newStatus) . "</strong></td></tr>"
            . "<tr><td style='padding:6px 0;color:#4b5563;'><strong>Updated By:</strong></td><td>" . e($updatedBy) . "</td></tr>"
            . "</table>"
            . "<div style='background:#f8fafc;border-left:4px solid {$headerBg};padding:12px 14px;margin:14px 0;'>"
            . "<strong>Official Remarks:</strong><br>" . nl2br(e($remarks))
            . "</div>"
            . "<p style='margin-top:18px;'><a href='{$trackUrl}' style='display:inline-block;background:{$headerBg};color:#ffffff;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:bold;'>Track Your Complaint Live</a></p>"
            . "</div></div>";

        return $this->sendEmail([$citizenEmail], $subject, $html);
    }

    private function sendEmail(array $recipientEmails, string $subject, string $html): bool
    {
        if (empty($recipientEmails)) {
            return false;
        }

        // Method 1 (Render Free Tier - HTTPS Port 443): Google Apps Script Mail Webhook
        $webhookUrl = trim((string) env('MAIL_WEBHOOK_URL', ''));
        if ($webhookUrl !== '') {
            try {
                $resp = Http::timeout(15)->post($webhookUrl, [
                    'to' => implode(',', $recipientEmails),
                    'subject' => $subject,
                    'html' => $html,
                    'from_name' => (string) env('MAIL_FROM_NAME', 'CivicCare Portal'),
                ]);
                if ($resp->successful() || $resp->status() === 302) {
                    return true;
                }
                Log::warning('MAIL_WEBHOOK_URL failed with status ' . $resp->status() . ': ' . $resp->body());
            } catch (\Throwable $e) {
                Log::warning('MAIL_WEBHOOK_URL exception: ' . $e->getMessage());
            }
        }

        // Method 2 (Render Free Tier - HTTPS Port 443): Brevo REST API
        $brevoKey = trim((string) env('BREVO_API_KEY', ''));
        if ($brevoKey !== '') {
            try {
                $senderEmail = (string) env('MAIL_FROM_ADDRESS', env('MAIL_USERNAME', ''));
                $resp = Http::timeout(12)
                    ->withHeaders([
                        'api-key' => $brevoKey,
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json',
                    ])
                    ->post('https://api.brevo.com/v3/smtp/email', [
                        'sender' => [
                            'name' => (string) env('MAIL_FROM_NAME', 'CivicCare Portal'),
                            'email' => $senderEmail,
                        ],
                        'to' => array_map(fn ($email) => ['email' => $email], $recipientEmails),
                        'subject' => $subject,
                        'htmlContent' => $html,
                    ]);
                if ($resp->successful()) {
                    return true;
                }
                Log::warning('Brevo API failed: ' . $resp->status() . ' ' . $resp->body());
            } catch (\Throwable $e) {
                Log::warning('Brevo API exception: ' . $e->getMessage());
            }
        }

        // Method 3 (Localhost / Paid Render): Standard SMTP
        $mailer = config('mail.default', env('MAIL_MAILER', 'log'));
        $smtpUser = env('MAIL_USERNAME');
        $smtpPass = env('MAIL_PASSWORD');
        if ($mailer === 'smtp' && !empty($smtpUser) && !empty($smtpPass)) {
            try {
                Mail::html($html, function ($message) use ($recipientEmails, $subject) {
                    $message->to($recipientEmails)->subject($subject);
                });
                return true;
            } catch (\Throwable $e) {
                Log::warning('SMTP email notification failed: ' . $e->getMessage());
            }
        }

        return false;
    }

    private function adminMatchesLocation(User $admin, string $complaintLoc): bool
    {
        $place = strtolower(trim((string) ($admin->place ?? '')));
        $city = strtolower(trim((string) ($admin->city ?? '')));
        $district = strtolower(trim((string) ($admin->district ?? '')));
        $state = strtolower(trim((string) ($admin->state ?? '')));

        if ($place === '' && $city === '' && $district === '' && $state === '') {
            return $admin->isSuperAdmin();
        }

        if ($complaintLoc === '') {
            return false;
        }

        if ($city !== '') {
            if (str_contains($complaintLoc, $city)) {
                return true;
            }
            if ($place !== '' && str_contains($complaintLoc, $place)) {
                return true;
            }
            return false;
        }

        if ($place !== '') {
            return str_contains($complaintLoc, $place);
        }

        if ($district !== '') {
            return str_contains($complaintLoc, $district);
        }

        return str_contains($complaintLoc, $state);
    }
}
