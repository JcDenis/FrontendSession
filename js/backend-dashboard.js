/*global $, dotclear */
'use strict';

dotclear.ready(() => {
  dotclear.FrontendSession = dotclear.getData('FrontendSession');

  dotclear.FrontendSession.pendingCount = (icon) => {
    dotclear.services(
      'FrontendSessionPendingCount',
      (data) => {
        try {
          const response = JSON.parse(data);
          if (response?.success) {
            if (response?.payload.ret) {
              const { msg, profil_msg } = response.payload;
              const counter = `${msg}|${profil_msg}`;
              if (msg !== undefined && counter !== dotclear.FrontendSession.counter) {
                // First pass or counters changed
                // Pending registrations
                const href = icon.attr('href');
                const param = `${href.includes('?') ? '&' : '?'}status=${dotclear.FrontendSession.status}`;
                const url = `${href}${param}`;
                const nb_label = $('#dashboard-main #icons span.FrontendSession-icon-title-pending');
                if (nb_label.length) {
                  // Update count if exists
                  nb_label.text(msg);
                } else if (msg !== '' && icon.length) {
                  // Add full element (link + counter)
                  icon.after(` <a href="${url}"><span class="FrontendSession-icon-title-pending">${msg}</span></a>`);
                }
                // Pending profile changes
                const profil_label = $('#dashboard-main #icons span.FrontendSession-icon-title-profil');
                if (profil_label.length) {
                  profil_label.text(profil_msg || '');
                } else if (profil_msg && icon.length) {
                  icon
                    .parent()
                    .append(` <a href="${dotclear.FrontendSession.profil_url}"><span class="FrontendSession-icon-title-profil">${profil_msg}</span></a>`);
                }
                const nb = (response.payload.nb || 0) + (response.payload.profil_nb || 0);
                // Badge on icon
                dotclear.badge(icon, {
                  id: 'FrontendSession_pending',
                  value: nb,
                  remove: nb <= 0,
                  type: 'info',
                  sibling: true,
                  icon: true,
                });
                // Badge on module
                dotclear.badge($('#incoming-submissions'), {
                  id: 'FrontendSession_pending',
                  value: nb,
                  remove: nb <= 0,
                  type: 'info',
                });
                // Store current counters
                dotclear.FrontendSession.counter = counter;
              }
            }
          } else {
            console.log(dotclear.debug && response?.message ? response.message : 'Dotclear REST server error');
            return;
          }
        } catch (e) {
          console.log(e);
        }
      },
      (error) => {
        console.log(error);
      },
      true, // Use GET method
      { json: 1 },
    );
  };

  let icon = $('#dashboard-main #icons p a[href*="Users"]');
  if (!icon.length) {
    icon = $('#dashboard-main #icons p #icon-process-users-fav');
  }
  if (icon.length) {
    // Icon exists on dashboard
    // First pass
    dotclear.FrontendSession.pendingCount(icon);
    // Then fired every 60 seconds
    dotclear.FrontendSession.timer = setInterval(
      dotclear.FrontendSession.pendingCount,
      (dotclear.FrontendSession.interval || 60) * 1000,
      icon,
    );
  }
});
