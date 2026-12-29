{if $owner_review}
    <section id="owner-review" class="panel panel-default" aria-labelledby="owner-review-heading">
        <div class="panel-heading">
            <h2 id="owner-review-heading">{lang 'Revenue and reliability check'}</h2>
        </div>
        <ul class="list-group">
            {each $sCheck => $sEvidence in $owner_review}
                <li class="list-group-item">
                    {% escape($sEvidence) %}
                    {if $sCheck == 'approvals'}
                        <a href="{{ $design->url(PH7_ADMIN_MOD, 'main', 'stat') }}#pending-activations">{lang 'Review both weeks'}</a>
                    {elseif $sCheck == 'plan'}
                        <a href="{{ $design->url(PH7_ADMIN_MOD, 'setting', 'general') }}#p=registration">{lang 'Check the starting plan'}</a>
                    {elseif $sCheck == 'billing'}
                        <a href="{{ $design->url('payment', 'admin', 'config') }}">{lang 'Review checkout'}</a>
                    {else}
                        <a href="{{ $design->url(PH7_ADMIN_MOD, 'info', 'launchreadiness') }}">{lang 'Review site health'}</a>
                    {/if}
                </li>
            {/each}
        </ul>
        <div class="panel-footer">
            <a href="{{ $design->url('ph7cms-helper', 'main', 'support') }}">{lang 'Explore optional monthly support'}</a>
        </div>
    </section>
{/if}
