<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-default">
            <div class="panel-body">
                {if !empty($content)}
                    <div class="s_bMarg">
                        <h2>{lang 'Next steps'}</h2>
                        <div>{content}</div>
                    </div>
                {else}
                    <p class="s_bMarg">{lang 'Your extension is now listed in Module Manager.'}</p>
                {/if}
                <a class="btn btn-primary" href="{{ $design->url(PH7_ADMIN_MOD, 'module', 'index') }}">{lang 'Back to Module Manager'}</a>
            </div>
        </div>
        <p class="center small">
            <a href="https://x.com/intent/post?url=https%3A%2F%2Fph7builder.com%2F" target="_blank" rel="noopener noreferrer">
                {lang 'Share pH7Builder on X'} <span class="sr-only">{lang '(opens in a new tab)'}</span>
            </a>
        </p>
    </div>
</div>
