<p class="well well-sm">
    <a href="{{ $design->url(PH7_ADMIN_MOD, 'info', 'launchreadiness') }}"><strong>{lang 'Launch readiness'}</strong></a>
    {if $launch_needs_attention}
        <span class="label label-danger">{lang 'Needs attention'}</span>
    {else}
        <span class="label label-success">{lang 'Quick checks passed'}</span>
    {/if}
</p>
