<div class="center">
    {if !empty($chatroom_url)}
        <iframe
            src="{chatroom_url}"
            frameborder="0"
            scrolling="no"
            allow="microphone; camera"
            height="500"
            width="100%"
        >
        </iframe>
    {else}
        <p>{lang 'Group chat is not configured. Browse member profiles to see available messaging options.'}</p>
        <a href="{{ $design->url('user', 'browse', 'index') }}" class="btn btn-primary" data-load="ajax">{lang 'Browse Members'}</a>
    {/if}
</div>
