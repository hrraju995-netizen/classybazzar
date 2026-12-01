"use client";

import { useEffect, useState } from "react";

export default function CountdownTimer({ startsAt = null, endsAt = null }) {
  const [state, setState] = useState({
    visible: false,
    mode: "ends", // 'starts' | 'ends'
    days: "00",
    hours: "00",
    minutes: "00",
    seconds: "00",
  });

  useEffect(() => {
    const startMs = startsAt ? new Date(startsAt).getTime() : NaN;
    const endMs = endsAt ? new Date(endsAt).getTime() : NaN;

    const tick = () => {
      const now = Date.now();
      let target = NaN;
      let mode = "ends";

      if (Number.isFinite(startMs) && now < startMs) {
        target = startMs;
        mode = "starts";
      } else if (Number.isFinite(endMs) && now < endMs) {
        target = endMs;
        mode = "ends";
      } else {
        setState((prev) => (prev.visible ? { ...prev, visible: false } : prev));
        return false;
      }

      const diff = Math.max(0, target - now);
      const d = Math.floor(diff / (1000 * 60 * 60 * 24));
      const h = Math.floor((diff / (1000 * 60 * 60)) % 24);
      const m = Math.floor((diff / 1000 / 60) % 60);
      const s = Math.floor((diff / 1000) % 60);

      setState({
        visible: true,
        mode,
        days: String(d).padStart(2, "0"),
        hours: String(h).padStart(2, "0"),
        minutes: String(m).padStart(2, "0"),
        seconds: String(s).padStart(2, "0"),
      });
      return true;
    };

    if (!tick()) return;
    const timer = setInterval(() => {
      if (!tick()) clearInterval(timer);
    }, 1000);

    return () => clearInterval(timer);
  }, [startsAt, endsAt]);

  if (!state.visible) return null;

  return (
    <div className="flex flex-wrap items-center justify-start gap-3 font-sans select-none w-full my-2">
      {state.mode === "starts" && (
        <span className="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-amber-100 text-amber-800">
          Starts In
        </span>
      )}
      <div className="flex items-center gap-2 sm:gap-4 md:gap-5">
        <div className="flex flex-col items-center">
          <span className="text-[10px] sm:text-xs md:text-sm font-semibold opacity-80 mb-0.5 sm:mb-1 uppercase tracking-wider">Days</span>
          <span className="text-xl sm:text-2xl md:text-[32px] font-bold tracking-tight leading-none">{state.days}</span>
        </div>
        <div className="text-lg sm:text-xl md:text-3xl font-bold text-[var(--color-primary)] self-center pt-3 sm:pt-4">:</div>
        <div className="flex flex-col items-center">
          <span className="text-[10px] sm:text-xs md:text-sm font-semibold opacity-80 mb-0.5 sm:mb-1 uppercase tracking-wider">Hours</span>
          <span className="text-xl sm:text-2xl md:text-[32px] font-bold tracking-tight leading-none">{state.hours}</span>
        </div>
        <div className="text-lg sm:text-xl md:text-3xl font-bold text-[var(--color-primary)] self-center pt-3 sm:pt-4">:</div>
        <div className="flex flex-col items-center">
          <span className="text-[10px] sm:text-xs md:text-sm font-semibold opacity-80 mb-0.5 sm:mb-1 uppercase tracking-wider">Minutes</span>
          <span className="text-xl sm:text-2xl md:text-[32px] font-bold tracking-tight leading-none">{state.minutes}</span>
        </div>
        <div className="text-lg sm:text-xl md:text-3xl font-bold text-[var(--color-primary)] self-center pt-3 sm:pt-4">:</div>
        <div className="flex flex-col items-center">
          <span className="text-[10px] sm:text-xs md:text-sm font-semibold opacity-80 mb-0.5 sm:mb-1 uppercase tracking-wider">Seconds</span>
          <span className="text-xl sm:text-2xl md:text-[32px] font-bold text-[var(--color-primary)] tracking-tight leading-none">{state.seconds}</span>
        </div>
      </div>
    </div>
  );
}
