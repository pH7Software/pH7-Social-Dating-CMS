<div class="panel panel-default s_bMarg">
    <div class="panel-heading bold">{lang 'Paid membership readiness (optional)'}</div>
    <div class="panel-body">
        <p>
            {lang '%0% of %1% payment essentials are ready.', $revenue_ready_count, $revenue_total_count}
        </p>

        <div
            class="progress"
            role="progressbar"
            aria-label="{lang 'Paid membership readiness'}"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-valuenow="{% $revenue_readiness_percentage %}"
        >
            <div
                class="progress-bar"
                style="width: {% $revenue_readiness_percentage %}%"
            >
                {% $revenue_readiness_percentage %}%
            </div>
        </div>

        <ul class="list-group">
            <li class="list-group-item">
                {if $revenue_payment_module_ready}
                    <span class="label label-success">{lang 'Ready'}</span>
                {else}
                    <span class="label label-warning">{lang 'Needs attention'}</span>
                {/if}
                {if !$revenue_payment_module_ready}
                    <a href="{{ $design->url(PH7_ADMIN_MOD, 'module', 'disable') }}">
                        {lang 'Enable the payment module'}
                    </a>
                {/if}
            </li>
            <li class="list-group-item">
                {if $revenue_paid_membership_ready}
                    <span class="label label-success">{lang 'Ready'}</span>
                {else}
                    <span class="label label-warning">{lang 'Needs attention'}</span>
                {/if}
                {if !$revenue_paid_membership_ready}
                    <a href="{{ $design->url('payment', 'admin', 'membershiplist') }}">
                        {lang 'Enable at least one paid membership'}
                    </a>
                {/if}
            </li>
            <li class="list-group-item">
                {if $revenue_payment_gateway_ready}
                    <span class="label label-success">{lang 'Ready'}</span>
                {else}
                    <span class="label label-warning">{lang 'Needs attention'}</span>
                {/if}
                {if !$revenue_payment_gateway_ready}
                    <a href="{{ $design->url('payment', 'admin', 'config') }}">
                        {lang 'Configure an available payment gateway'}
                    </a>
                {/if}
            </li>
        </ul>

        {if $revenue_readiness_percentage == 100}
            <p class="success_msg">
                {lang 'Your paid membership checkout is ready for a complete sandbox purchase test.'}
            </p>
        {else}
            <p class="info_msg">
                {lang 'Complete these essentials before promoting paid memberships to members.'}
            </p>
        {/if}
    </div>
</div>
