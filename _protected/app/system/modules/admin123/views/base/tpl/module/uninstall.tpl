<div class="row">
    <div class="col-md-8 col-md-offset-2">
        <div class="panel panel-default">
            <div class="panel-body">
                {if !empty($content)}
                    <div class="s_bMarg">
                        <h2>{lang 'Removal notes'}</h2>
                        <div>{content}</div>
                    </div>
                {/if}
                <a class="btn btn-default" href="{{ $design->url(PH7_ADMIN_MOD, 'module', 'index') }}">{lang 'Back to Module Manager'}</a>
            </div>
        </div>
    </div>
</div>
