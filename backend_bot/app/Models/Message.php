<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Message extends Model
{
    use HasFactory;
    protected $fillable = [
        'chat_id',
        'sender',
        'message',
        'emotion',
        'emotion_score'
    ];

    public function chats()
    {
        return $this->belongsTo(Chat::class);
    }
}