/*
 * JFD e.V. – PayPal-Spendenbutton (Donate SDK)
 *
 * Markup (Spenden-Box, Templates/JfdDonation.fluid.html):
 *   <div class="jfd-paypal" data-jfd-paypal="HOSTED_BUTTON_ID" data-jfd-paypal-target="ID_DES_ZIELS">
 *     <a href="https://www.paypal.com/donate/?hosted_button_id=…" data-jfd-paypal-open>…</a>
 *     <div id="ID_DES_ZIELS" hidden></div>
 *   </div>
 *
 * Beim Seitenaufruf lädt das SDK und rendert den offiziellen PayPal-Button unsichtbar ins Ziel.
 * Ein Klick auf Betrag oder Spenden-Button löst diesen Button aus, und PayPal öffnet das eingebettete Spendenfenster.
 * Bis das SDK bereit ist (oder ohne JavaScript), führen die Links zur PayPal-Spendenseite.
 * Die PayPal-Domains sind in Configuration/ContentSecurityPolicies.php freigegeben.
 */
(function () {
  'use strict';

  var SDK_URL = 'https://www.paypalobjects.com/donate/sdk/donate-sdk.js';
  var IMAGE = {
    src: 'https://www.paypalobjects.com/de_DE/DE/i/btn/btn_donateCC_LG.gif',
    alt: 'Spenden mit dem PayPal-Button',
    title: 'PayPal - The safer, easier way to pay online!'
  };
  // Nonce der Seite (Content Security Policy von TYPO3), nur während der Ausführung verfügbar
  var pageNonce = (document.currentScript && document.currentScript.nonce) || '';

  function loadSdk() {
    return new Promise(function (resolve, reject) {
      if (window.PayPal && window.PayPal.Donation) {
        resolve();
        return;
      }
      var script = document.createElement('script');
      script.src = SDK_URL;
      script.charset = 'UTF-8';
      script.async = true;
      if (pageNonce) {
        script.nonce = pageNonce;
      }
      script.onload = function () { resolve(); };
      script.onerror = function () { reject(new Error('PayPal SDK konnte nicht geladen werden')); };
      document.head.appendChild(script);
    });
  }

  function render(box) {
    var id = box.getAttribute('data-jfd-paypal');
    var target = document.getElementById(box.getAttribute('data-jfd-paypal-target'));
    if (!id || !target) {
      return;
    }
    window.PayPal.Donation.Button({
      env: 'production',
      hosted_button_id: id,
      image: IMAGE
    }).render('#' + target.id);
    box.setAttribute('data-jfd-paypal-state', 'ready');
  }

  var boxes = document.querySelectorAll('[data-jfd-paypal]');
  if (!boxes.length) {
    return;
  }

  loadSdk().then(function () {
    Array.prototype.forEach.call(boxes, render);
  }).catch(function () {
    // Links zur PayPal-Spendenseite bleiben als Fallback aktiv
  });

  document.addEventListener('click', function (event) {
    var trigger = event.target.closest('[data-jfd-paypal-open]');
    if (!trigger) {
      return;
    }
    var box = trigger.closest('[data-jfd-paypal]');
    if (!box || box.getAttribute('data-jfd-paypal-state') !== 'ready') {
      return; // SDK noch nicht bereit: normaler Link
    }
    var target = document.getElementById(box.getAttribute('data-jfd-paypal-target'));
    var paypalButton = target && target.querySelector('img, button, input[type="image"], a');
    if (paypalButton) {
      event.preventDefault();
      paypalButton.click();
    }
  });
})();
