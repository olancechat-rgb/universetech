<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Phase 22C — every outgoing email attempt (SMTP or log mailer) with status + error. */
class MailLog extends Model
{
    protected $fillable = [
        'to_email', 'to_name', 'subject', 'body', 'template_key', 'status', 'mailer', 'error',
    ];

    public function statusLabel(): string
    {
        return $this->status === 'sent' ? 'Sent' : 'Failed';
    }

    public function statusTone(): string
    {
        return $this->status === 'sent' ? 'success' : 'danger';
    }
}
