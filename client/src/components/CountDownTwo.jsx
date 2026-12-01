"use client";

import { useState, useEffect } from "react";

export default function CountdownTwo({ targetDate }) {
  const parsedTarget = targetDate ? new Date(targetDate).getTime() : NaN;
  const [expired, setExpired] = useState(false);
  const [timeLeft, setTimeLeft] = useState({
    days: "00",
    hours: "00",
    minutes: "00",
    seconds: "00",
  });

  useEffect(() => {
    if (!Number.isFinite(parsedTarget)) return;

    const update = () => {
      const now = Date.now();
      const difference = parsedTarget - now;

      if (difference <= 0) {
        setExpired(true);
        return false;
      }

      const d = Math.floor(difference / (1000 * 60 * 60 * 24));
      const h = Math.floor((difference % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
      const m = Math.floor((difference % (1000 * 60 * 60)) / (1000 * 60));
      const s = Math.floor((difference % (1000 * 60)) / 1000);

      setTimeLeft({
        days: String(d).padStart(2, "0"),
        hours: String(h).padStart(2, "0"),
        minutes: String(m).padStart(2, "0"),
        seconds: String(s).padStart(2, "0"),
      });
      return true;
    };

    if (!update()) return;

    const timer = setInterval(() => {
      if (!update()) clearInterval(timer);
    }, 1000);

    return () => clearInterval(timer);
  }, [parsedTarget]);

  if (!targetDate || !Number.isFinite(parsedTarget) || expired) {
    return null;
  }

  const timerItems = [
    { value: timeLeft.days, label: "Days" },
    { value: timeLeft.hours, label: "Hours" },
    { value: timeLeft.minutes, label: "Minutes" },
    { value: timeLeft.seconds, label: "Seconds" },
  ];

  return (
    <div className="flex items-center justify-center md:justify-start bg-transparent">
      <div className="flex gap-3 sm:gap-4 md:gap-5">
        {timerItems.map((item, index) => (
          <div
            key={index}
            className="flex flex-col items-center justify-center w-[56px] h-[56px] sm:w-[70px] sm:h-[70px] md:w-[80px] md:h-[80px] bg-white rounded-full text-black shadow-lg transition-all duration-300"
          >
            <span className="text-sm sm:text-base md:text-lg font-bold leading-none text-black">
              {item.value}
            </span>
            <span className="text-[8px] sm:text-[9px] md:text-[10px] text-gray-500 font-medium uppercase mt-0.5 tracking-wider">
              {item.label}
            </span>
          </div>
        ))}
      </div>
    </div>
  );
}
