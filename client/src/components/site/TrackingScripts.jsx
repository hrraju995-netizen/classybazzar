"use client";

import Script from "next/script";
import { usePathname } from "next/navigation";
import { useEffect, useState } from "react";

/**
 * Fire a cross-platform e-commerce marketing event (FB Pixel, GA4, GTM, TikTok).
 */
export function trackEvent(eventName, payload = {}) {
  if (typeof window === "undefined") return;

  try {
    if (typeof window.fbq === "function") {
      window.fbq("track", eventName, payload);
    }
    if (typeof window.gtag === "function") {
      window.gtag("event", eventName, payload);
    }
    if (Array.isArray(window.dataLayer)) {
      window.dataLayer.push({ event: eventName, ...payload });
    }
    if (window.ttq && typeof window.ttq.track === "function") {
      window.ttq.track(eventName, payload);
    }
    window.dispatchEvent(
      new CustomEvent("classybazar-pixel-event", {
        detail: { eventName, payload, time: new Date().toLocaleTimeString() },
      })
    );
  } catch {
    // Ignore ad-blocker interruptions
  }
}

const TrackingScripts = ({ tracking = {} }) => {
  const { fbPixelId, gaMeasurementId, gtmId, tiktokPixelId } = tracking;
  const pathname = usePathname();
  const [testMode, setTestMode] = useState(false);
  const [eventLogs, setEventLogs] = useState([]);

  useEffect(() => {
    if (typeof window === "undefined") return;
    const params = new URLSearchParams(window.location.search);
    if (params.get("pixel_test") === "1") {
      window.sessionStorage.setItem("classybazar_pixel_test", "1");
      setTestMode(true);
    } else if (window.sessionStorage.getItem("classybazar_pixel_test") === "1") {
      setTestMode(true);
    }
  }, []);

  useEffect(() => {
    const handler = (e) => {
      if (e?.detail) {
        setEventLogs((prev) => [e.detail, ...prev].slice(0, 8));
      }
    };
    window.addEventListener("classybazar-pixel-event", handler);
    return () => window.removeEventListener("classybazar-pixel-event", handler);
  }, []);

  // Track SPA PageView on route changes
  useEffect(() => {
    if (!pathname) return;
    trackEvent("PageView", { page_path: pathname });
  }, [pathname]);

  const configuredCount = [fbPixelId, gaMeasurementId, gtmId, tiktokPixelId].filter(Boolean).length;

  return (
    <>
      {fbPixelId && (
        <>
          <Script id="fb-pixel" strategy="afterInteractive">
            {`!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window,document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '${fbPixelId}');
fbq('track', 'PageView');`}
          </Script>
          <noscript>
            <img
              height="1"
              width="1"
              style={{ display: "none" }}
              alt=""
              src={`https://www.facebook.com/tr?id=${fbPixelId}&ev=PageView&noscript=1`}
            />
          </noscript>
        </>
      )}

      {gaMeasurementId && (
        <>
          <Script
            src={`https://www.googletagmanager.com/gtag/js?id=${gaMeasurementId}`}
            strategy="afterInteractive"
          />
          <Script id="ga4" strategy="afterInteractive">
            {`window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', '${gaMeasurementId}');`}
          </Script>
        </>
      )}

      {gtmId && (
        <Script id="gtm" strategy="afterInteractive">
          {`(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','${gtmId}');`}
        </Script>
      )}

      {tiktokPixelId && (
        <Script id="tiktok-pixel" strategy="afterInteractive">
          {`!function (w, d, t) {
w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"];
ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};
for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);
ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e};
ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};
var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;
var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
ttq.load('${tiktokPixelId}');ttq.page();
}(window, document, 'ttq');`}
        </Script>
      )}

      {/* Admin Live Pixel Diagnostics Overlay (?pixel_test=1) */}
      {testMode && (
        <div className="fixed bottom-4 left-4 z-[99999] w-[320px] max-w-[90vw] rounded-2xl bg-slate-900 text-white p-4 shadow-2xl border border-slate-700 font-poppins text-xs">
          <div className="flex items-center justify-between border-b border-slate-700 pb-2 mb-2.5">
            <span className="font-bold text-orange-400">Pixel & Tracking Diagnostics</span>
            <button
              type="button"
              onClick={() => {
                window.sessionStorage.removeItem("classybazar_pixel_test");
                setTestMode(false);
              }}
              className="text-slate-400 hover:text-white cursor-pointer px-1.5"
            >
              ✕
            </button>
          </div>

          <div className="space-y-1 mb-3">
            <div className="flex justify-between">
              <span className="text-slate-400">Facebook Pixel:</span>
              <span className={fbPixelId ? "text-emerald-400 font-semibold" : "text-slate-500"}>
                {fbPixelId || "Not set"}
              </span>
            </div>
            <div className="flex justify-between">
              <span className="text-slate-400">GA4 ID:</span>
              <span className={gaMeasurementId ? "text-emerald-400 font-semibold" : "text-slate-500"}>
                {gaMeasurementId || "Not set"}
              </span>
            </div>
            <div className="flex justify-between">
              <span className="text-slate-400">GTM ID:</span>
              <span className={gtmId ? "text-emerald-400 font-semibold" : "text-slate-500"}>
                {gtmId || "Not set"}
              </span>
            </div>
            <div className="flex justify-between">
              <span className="text-slate-400">TikTok Pixel:</span>
              <span className={tiktokPixelId ? "text-emerald-400 font-semibold" : "text-slate-500"}>
                {tiktokPixelId || "Not set"}
              </span>
            </div>
          </div>

          {configuredCount === 0 && (
            <p className="text-[11px] text-amber-300 bg-amber-950/60 border border-amber-700/50 rounded-lg p-2 mb-2.5">
              No Pixel IDs entered yet. Add your FB Pixel / GA4 / GTM / TikTok ID in Admin → Pixels & Tracking.
            </p>
          )}

          <button
            type="button"
            onClick={() => trackEvent("TestEvent", { source: "admin_diagnostic", value: 100, currency: "BDT" })}
            className="w-full py-1.5 rounded-lg bg-orange-500 hover:bg-orange-600 text-white font-semibold cursor-pointer mb-2"
          >
            Fire Test Event
          </button>

          <div className="max-h-28 overflow-y-auto space-y-1 bg-slate-950/80 rounded-lg p-2 border border-slate-800">
            {eventLogs.length === 0 ? (
              <span className="text-slate-500">Waiting for events...</span>
            ) : (
              eventLogs.map((ev, idx) => (
                <div key={idx} className="flex justify-between text-[11px]">
                  <span className="text-emerald-300 font-medium">{ev.eventName}</span>
                  <span className="text-slate-500">{ev.time}</span>
                </div>
              ))
            )}
          </div>
        </div>
      )}
    </>
  );
};

export default TrackingScripts;
