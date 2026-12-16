@extends('layouts.clinic.app')

@section('title', __('المحادثات الطبية'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-comments"></i> {{ __('صندوق المحادثات الطبية') }}</h1>
        <p>{{ __('غير مقروءة:') }} <strong>{{ (int) ($data['unread_total'] ?? 0) }}</strong></p>
    </div>
</div>

@php
    $conversations = collect($data['conversations'] ?? []);
    $selectedChat = $data['selected_chat'] ?? $conversations->first();
    $selectedId = $selectedChat['id'] ?? null;
@endphp

<div class="row">
    {{-- Conversations List --}}
    <div class="col-md-4 mb-4">
        <div class="tile p-0 overflow-hidden" style="height: 620px; display: flex; flex-direction: column;">
            <div class="p-3 border-bottom bg-light">
                <input type="text" id="chatSearchInput" class="form-control form-control-sm" placeholder="{{ __('بحث عن مريض...') }}">
            </div>
            <div class="list-group list-group-flush overflow-auto flex-grow-1" id="conversationsList">
                @forelse($conversations as $conv)
                    <a href="#"
                       class="list-group-item list-group-item-action conversation-item {{ (int) ($conv['id'] ?? 0) === (int) $selectedId ? 'active' : '' }}"
                       data-id="{{ $conv['id'] }}"
                       data-name="{{ $conv['patient_name'] ?? $conv['parent_name'] ?? '-' }}"
                       data-phone="{{ $conv['parent_phone'] ?? '' }}"
                       data-archived="{{ !empty($conv['archived']) ? '1' : '0' }}">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong class="text-truncate">{{ $conv['patient_name'] ?? $conv['parent_name'] ?? '-' }}</strong>
                            <small>{{ $conv['time'] ?? '' }}</small>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <small class="text-truncate" style="max-width: 82%;">{{ $conv['last_message'] ?? '' }}</small>
                            @if(!empty($conv['unread']))
                                <span class="badge badge-danger badge-pill">{{ $conv['unread'] }}</span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="text-center text-muted py-5">{{ __('لا توجد محادثات بعد.') }}</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Message Thread --}}
    <div class="col-md-8 mb-4">
        <div class="tile p-0 overflow-hidden" style="height: 620px; display: flex; flex-direction: column;">
            <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0" id="activeChatTitle">{{ $selectedChat['patient_name'] ?? $selectedChat['parent_name'] ?? __('اختر محادثة') }}</h5>
                    <small class="text-muted" id="activeChatSubtitle" dir="ltr">{{ $selectedChat['parent_phone'] ?? '' }}</small>
                </div>
                <div class="d-flex gap-2" id="chatHeaderActions" @if(!$selectedId) style="display: none !important;" @endif>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnArchiveChat">
                        <i class="fa fa-archive"></i> {{ __('أرشفة') }}
                    </button>
                </div>
            </div>

            <div class="flex-grow-1 overflow-auto p-3 bg-white" id="chatMessagesBox">
                @if($selectedChat && !empty($selectedChat['messages']))
                    @foreach($selectedChat['messages'] as $msg)
                        @php $isStaff = ($msg['sender'] ?? '') !== 'patient'; @endphp
                        <div class="d-flex mb-3 {{ $isStaff ? 'justify-content-end' : 'justify-content-start' }}">
                            <div class="p-2 px-3 rounded {{ $isStaff ? 'clinic-primary-bg' : 'bg-light border text-dark' }}" style="max-width: 72%;">
                                <div>{{ $msg['text'] ?? '' }}</div>
                                @if(!empty($msg['attachment_url']))
                                    <div class="mt-2">
                                        <a href="{{ route('clinic.chat.attachment', ['conversationId' => $selectedId, 'messageId' => $msg['id']]) }}" target="_blank" class="btn btn-xs {{ $isStaff ? 'btn-light' : 'btn-outline-primary' }}">
                                            <i class="fa fa-paperclip"></i> {{ $msg['filename'] ?? __('مرفق') }}
                                        </a>
                                    </div>
                                @endif
                                <small class="d-block mt-1" style="opacity: 0.75; font-size: 11px;">{{ $msg['time'] ?? '' }}</small>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="text-center text-muted py-5">{{ __('اختر محادثة لعرض الرسائل.') }}</div>
                @endif
            </div>

            <form id="chatSendForm" class="p-3 border-top bg-light" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="chat_id" id="activeChatId" value="{{ $selectedId }}">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <label class="btn btn-outline-secondary mb-0" title="{{ __('إرفاق ملف') }}">
                            <i class="fa fa-paperclip"></i>
                            <input type="file" name="attachment" id="chatAttachmentInput" class="d-none">
                        </label>
                    </div>
                    <input type="text" name="message" id="chatMessageInput" class="form-control" placeholder="{{ __('اكتب رسالتك للمريض...') }}">
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-clinic-primary"><i class="fa fa-send"></i> {{ __('إرسال') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
$(document).ready(function () {
    var activeChatId = $('#activeChatId').val();

    function escapeHtml(text) {
        return $('<div>').text(text || '').html();
    }

    function loadConversation(convId) {
        activeChatId = convId;
        $('#activeChatId').val(convId);
        var url = @json(route('clinic.chat.messages', ['conversationId' => '__ID__'])).replace('__ID__', convId);
        var readUrl = @json(route('clinic.chat.read', ['conversationId' => '__ID__'])).replace('__ID__', convId);
        $.post(readUrl, { _token: window.Laravel.csrfToken });
        $.getJSON(url).done(function (res) {
            var msgs = (res.data && Array.isArray(res.data.messages)) ? res.data.messages : (Array.isArray(res.data) ? res.data : []);
            var $box = $('#chatMessagesBox');
            if (!msgs.length) {
                $box.html('<div class="text-center text-muted py-5">' + @json(__('لا توجد رسائل في هذه المحادثة')) + '</div>');
                return;
            }
            $box.html(msgs.map(function (m) {
                var isStaff = (m.sender || '') !== 'patient';
                var attach = '';
                if (m.attachment_url || m.filename) {
                    var attUrl = @json(route('clinic.chat.attachment', ['conversationId' => '__CID__', 'messageId' => '__MID__']))
                        .replace('__CID__', convId).replace('__MID__', m.id);
                    attach = '<div class="mt-2"><a href="' + attUrl + '" target="_blank" class="btn btn-xs ' + (isStaff ? 'btn-light' : 'btn-outline-primary') + '"><i class="fa fa-paperclip"></i> ' + escapeHtml(m.filename || @json(__('مرفق'))) + '</a></div>';
                }
                return '<div class="d-flex mb-3 ' + (isStaff ? 'justify-content-end' : 'justify-content-start') + '">' +
                    '<div class="p-2 px-3 rounded ' + (isStaff ? 'clinic-primary-bg' : 'bg-light border text-dark') + '" style="max-width:72%;">' +
                    '<div>' + escapeHtml(m.text || m.message || '') + '</div>' + attach +
                    '<small class="d-block mt-1" style="opacity:.75;font-size:11px;">' + escapeHtml(m.time || '') + '</small>' +
                    '</div></div>';
            }).join(''));
            $box.scrollTop($box[0].scrollHeight);
        });
    }

    $('.conversation-item').on('click', function (e) {
        e.preventDefault();
        $('.conversation-item').removeClass('active');
        $(this).addClass('active');
        $('#activeChatTitle').text($(this).data('name'));
        $('#activeChatSubtitle').text($(this).data('phone'));
        loadConversation($(this).data('id'));
    });

    $('#chatSearchInput').on('input', function () {
        var q = $(this).val().toLowerCase();
        $('.conversation-item').each(function () {
            var name = String($(this).data('name') || '').toLowerCase();
            $(this).toggle(name.indexOf(q) !== -1);
        });
    });

    $('#chatSendForm').on('submit', function (e) {
        e.preventDefault();
        if (!activeChatId) return;
        var fd = new FormData(this);
        $.ajax({
            url: @json(route('clinic.chat.send')),
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) {
                $('#chatMessageInput').val('');
                $('#chatAttachmentInput').val('');
                loadConversation(activeChatId);
            },
            error: function (xhr) {
                toastr.error(xhr.responseJSON?.message || @json(__('تعذر إرسال الرسالة')));
            }
        });
    });

    $('#btnArchiveChat').on('click', function () {
        if (!activeChatId) return;
        var url = @json(route('clinic.chat.archive', ['conversationId' => '__ID__'])).replace('__ID__', activeChatId);
        $.post(url, { _token: window.Laravel.csrfToken, archived: 1 })
            .done(function () { toastr.success(@json(__('تمت أرشفة المحادثة'))); location.reload(); });
    });
});
</script>
@endpush
