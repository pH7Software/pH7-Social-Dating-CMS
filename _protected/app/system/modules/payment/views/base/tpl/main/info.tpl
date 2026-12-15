<div class="center">
    <div class="col-md-8 col-md-offset-2">
        <ul class="list-group">
            <li class="list-group-item bold">
                {lang 'Membership Name: %0%', '<span class="italic text-info">' . escape($membershipName) . '</span>'}
            </li>
            <li class="list-group-item bold">
                {lang 'Expiration: %0%', '<span class="italic text-danger">' . escape($expirationDate) . '</span>'}
                {if !empty($expiry_calendar)}
                    <div>
                        <a download="membership.ics" href="data:text/calendar;charset=utf-8;base64,{% base64_encode($expiry_calendar) %}">
                            {lang 'Download expiry date for your calendar (.ics)'}
                        </a>
                    </div>
                {/if}
            </li>
        </ul>
        <p>
            <a class="btn btn-primary btn-md" href="{{ $design->url('payment', 'main', 'membership') }}">
                {lang 'Renew/Upgrade your Membership'}
            </a>
        </p>
    </div>
</div>
