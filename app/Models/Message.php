<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
class Message extends Model
{
    use HasApiTokens, HasFactory, Notifiable;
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