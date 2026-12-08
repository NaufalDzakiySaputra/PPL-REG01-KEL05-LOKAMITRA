<?php

use App\Models\GrupChat;
use App\Services\ChatAksesService;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Channel untuk ruang chat (PBI-049 & PBI-050)
Broadcast::channel('ruang.{grupChatId}', function ($user, $grupChatId) {
    $grup = GrupChat::findOrFail($grupChatId);
    $akses = app(ChatAksesService::class);

    // User boleh mengakses ruang jika boleh membaca
    return $akses->bolehMengakses($user, $grup) ? ['id' => $user->id] : false;
});
