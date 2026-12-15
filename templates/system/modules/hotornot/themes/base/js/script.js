/*
 * Author:        Pierre-Henry Soria <ph7software@gmail.com>
 * Copyright:     (c) 2012-2019, Pierre-Henry Soria. All Rights Reserved.
 * License:       MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 */

$('.hon_click').click(function () {
    window.location.reload(true);
});

(function () {
    'use strict';

    var oProfileCard = document.getElementById('hotornot_profile_card');
    var iActivePointerId = null;
    var iStartX = 0;
    var iStartY = 0;
    var iCurrentX = 0;
    var bDragged = false;
    var bSuppressProfileClick = false;

    function activateDecision(sActionId) {
        var oAction = document.getElementById(sActionId);

        if (oAction) {
            oAction.click();
        }
    }

    function resetProfileCard() {
        if (!oProfileCard) {
            return;
        }

        oProfileCard.classList.remove('hon_swipe_left', 'hon_swipe_right', 'hon_swipe_dragging');
        oProfileCard.style.removeProperty('--hon-swipe-progress');
        oProfileCard.style.removeProperty('transform');
        iActivePointerId = null;
        iCurrentX = 0;
    }

    function getSwipeThreshold() {
        return Math.min(120, Math.max(72, oProfileCard.offsetWidth * 0.25));
    }

    function startSwipe(oEvent) {
        if (!oEvent.isPrimary || oEvent.button !== 0 || iActivePointerId !== null) {
            return;
        }

        iActivePointerId = oEvent.pointerId;
        iStartX = oEvent.clientX;
        iStartY = oEvent.clientY;
        iCurrentX = 0;
        bDragged = false;
        bSuppressProfileClick = false;
        oProfileCard.classList.add('hon_swipe_dragging');

        // Keep a tap on the avatar targeted at its original profile link.
        if (oEvent.isTrusted) {
            oEvent.target.setPointerCapture(oEvent.pointerId);
        }
    }

    function moveSwipe(oEvent) {
        var iDistanceY;
        var fProgress;

        if (!oProfileCard || oEvent.pointerId !== iActivePointerId) {
            return;
        }

        iCurrentX = oEvent.clientX - iStartX;
        iDistanceY = oEvent.clientY - iStartY;

        if (Math.abs(iDistanceY) > Math.abs(iCurrentX) && Math.abs(iDistanceY) > 10) {
            resetProfileCard();
            return;
        }

        if (!bDragged && Math.abs(iCurrentX) < 8) {
            return;
        }

        bDragged = true;
        fProgress = Math.min(1, Math.abs(iCurrentX) / getSwipeThreshold());
        oProfileCard.classList.toggle('hon_swipe_left', iCurrentX < 0);
        oProfileCard.classList.toggle('hon_swipe_right', iCurrentX > 0);
        oProfileCard.style.setProperty('--hon-swipe-progress', String(fProgress));
        oProfileCard.style.transform = 'translate3d(' + iCurrentX + 'px, 0, 0) rotate(' + (iCurrentX / 25) + 'deg)';
    }

    function finishSwipe(oEvent) {
        var sActionId = '';

        if (!oProfileCard || oEvent.pointerId !== iActivePointerId) {
            return;
        }

        moveSwipe(oEvent);
        if (iActivePointerId === null) {
            return;
        }

        bSuppressProfileClick = bDragged;
        if (Math.abs(iCurrentX) >= getSwipeThreshold()) {
            sActionId = iCurrentX < 0 ? 'hotornot_skip' : 'hotornot_interested';
        }

        resetProfileCard();
        if (sActionId) {
            activateDecision(sActionId);
        }
    }

    if (oProfileCard && window.PointerEvent) {
        oProfileCard.classList.add('hon_swipe_enabled');
        oProfileCard.addEventListener('pointerdown', startSwipe);
        oProfileCard.addEventListener('pointermove', moveSwipe);
        oProfileCard.addEventListener('pointerup', finishSwipe);
        oProfileCard.addEventListener('pointercancel', function (oEvent) {
            if (oEvent.pointerId === iActivePointerId) {
                resetProfileCard();
            }
        });
        oProfileCard.addEventListener('dragstart', function (oEvent) {
            oEvent.preventDefault();
        });
        oProfileCard.addEventListener('click', function (oEvent) {
            if (bSuppressProfileClick && oEvent.detail > 0) {
                oEvent.preventDefault();
                bSuppressProfileClick = false;
            }
        }, true);
    }

    $(document).on('keydown.ph7HotOrNot', function (oEvent) {
        var $oTarget = $(oEvent.target);
        var sActionId;

        if (
            !oProfileCard || oEvent.repeat || oEvent.altKey || oEvent.ctrlKey || oEvent.metaKey || oEvent.shiftKey ||
            $oTarget.is('a, input, textarea, select, button') ||
            $oTarget.closest('[contenteditable]').length
        ) {
            return;
        }

        if (oEvent.key === 'ArrowLeft') {
            sActionId = 'hotornot_skip';
        } else if (oEvent.key === 'ArrowRight') {
            sActionId = 'hotornot_interested';
        } else {
            return;
        }

        oEvent.preventDefault();
        activateDecision(sActionId);
    });
}());
