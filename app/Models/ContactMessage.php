<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A message sent through the public contact form.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string $enquiry_type
 * @property string $message
 */
#[Fillable(['name', 'email', 'phone', 'enquiry_type', 'message', 'ip_address'])]
class ContactMessage extends Model
{
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function enquiryLabel(): string
    {
        return config("site.enquiry_types.{$this->enquiry_type}", $this->enquiry_type);
    }
}
