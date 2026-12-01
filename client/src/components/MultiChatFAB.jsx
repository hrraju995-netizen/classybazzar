"use client";

import React, { useState } from "react";
import {
  FaWhatsapp,
  FaFacebookMessenger,
  FaPhoneAlt,
  FaEnvelope,
  FaTelegramPlane,
  FaInstagram,
  FaLink,
} from "react-icons/fa";
import { BiCommentDetail } from "react-icons/bi";
import { IoClose } from "react-icons/io5";

function buildButtonConfig(item, index) {
  const platform = String(item?.platform || "custom").toLowerCase();
  const raw = String(item?.value || "").trim();
  if (!raw) return null;

  switch (platform) {
    case "whatsapp": {
      const digits = raw.replace(/\D/g, "");
      if (!digits) return null;
      return {
        id: `whatsapp-${index}`,
        icon: <FaWhatsapp size={22} />,
        bg: "bg-[#25D366] hover:bg-[#20ba5a]",
        href: raw.startsWith("http") ? raw : `https://wa.me/${digits}`,
        label: item.label || "WhatsApp",
        target: "_blank",
      };
    }
    case "messenger":
      return {
        id: `messenger-${index}`,
        icon: <FaFacebookMessenger size={21} />,
        bg: "bg-[#0084FF] hover:bg-[#0073e6]",
        href: raw.startsWith("http") ? raw : `https://m.me/${raw.replace(/^@/, "")}`,
        label: item.label || "Messenger",
        target: "_blank",
      };
    case "phone":
    case "call":
      return {
        id: `phone-${index}`,
        icon: <FaPhoneAlt size={18} />,
        bg: "bg-[var(--color-button,#eb6e1b)] hover:opacity-90",
        href: raw.startsWith("tel:") ? raw : `tel:${raw}`,
        label: item.label || "Call Us",
      };
    case "email":
      return {
        id: `email-${index}`,
        icon: <FaEnvelope size={19} />,
        bg: "bg-red-500 hover:bg-red-600",
        href: raw.startsWith("mailto:") ? raw : `mailto:${raw}`,
        label: item.label || "Email Us",
      };
    case "telegram":
      return {
        id: `telegram-${index}`,
        icon: <FaTelegramPlane size={21} />,
        bg: "bg-[#229ED9] hover:bg-[#1b8bc0]",
        href: raw.startsWith("http") ? raw : `https://t.me/${raw.replace(/^@/, "")}`,
        label: item.label || "Telegram",
        target: "_blank",
      };
    case "instagram":
      return {
        id: `instagram-${index}`,
        icon: <FaInstagram size={21} />,
        bg: "bg-[#E1306C] hover:bg-[#c7255c]",
        href: raw.startsWith("http") ? raw : `https://instagram.com/${raw.replace(/^@/, "")}`,
        label: item.label || "Instagram",
        target: "_blank",
      };
    default:
      return {
        id: `custom-${index}`,
        icon: <FaLink size={18} />,
        bg: "bg-gray-800 hover:bg-black",
        href: raw,
        label: item.label || "Contact",
        target: raw.startsWith("http") ? "_blank" : "_self",
      };
  }
}

const MultiChatFAB = ({ settings }) => {
  const [isOpen, setIsOpen] = useState(false);

  const contact = settings?.contact ?? {};
  if (contact.showFloatingChat === false) {
    return null;
  }

  // Use admin-configured chatButtons CRUD list if available; otherwise fallback to legacy fields
  const rawButtons = Array.isArray(contact.chatButtons)
    ? contact.chatButtons
    : [
        contact.whatsapp && { platform: "whatsapp", label: "WhatsApp", value: contact.whatsapp },
        contact.messenger && { platform: "messenger", label: "Messenger", value: contact.messenger },
        contact.phone && { platform: "phone", label: "Call Us", value: contact.phone },
        contact.email && { platform: "email", label: "Email Us", value: contact.email },
      ].filter(Boolean);

  // Reverse so first item in admin repeater sits closest to the toggle button
  const actions = [...rawButtons]
    .map((item, idx) => buildButtonConfig(item, idx))
    .filter(Boolean)
    .reverse();

  if (actions.length === 0) {
    return null;
  }

  return (
    <div className="fixed bottom-20 right-4 sm:bottom-20 sm:right-6 md:bottom-8 md:right-8 z-[9990] flex flex-col items-center">
      <div className="flex flex-col-reverse items-center gap-2 sm:gap-3 mb-2.5 pointer-events-none">
        {actions.map((action, index) => {
          const delayClass = isOpen
            ? "transition-all duration-300 ease-out"
            : "transition-all duration-200 ease-in";

          return (
            <a
              key={action.id}
              href={action.href}
              target={action.target || "_self"}
              rel="noopener noreferrer"
              title={action.label}
              aria-label={action.label}
              style={{
                transitionDelay: isOpen ? `${index * 45}ms` : `${(actions.length - 1 - index) * 25}ms`,
              }}
              className={`
                w-11 h-11 sm:w-12 sm:h-12 rounded-full text-white ${action.bg} shadow-lg
                flex items-center justify-center cursor-pointer
                hover:scale-110 active:scale-95
                ${delayClass}
                ${
                  isOpen
                    ? "opacity-100 translate-y-0 scale-100 pointer-events-auto"
                    : "opacity-0 translate-y-12 scale-50 pointer-events-none"
                }
              `}
            >
              {action.icon}
            </a>
          );
        })}
      </div>

      <button
        onClick={() => setIsOpen(!isOpen)}
        aria-label="Toggle Contact Menu"
        className={`
          w-12 h-12 sm:w-14 sm:h-14 bg-[var(--color-button)] hover:bg-black text-white rounded-full
          shadow-xl hover:shadow-2xl transition-all duration-300
          flex items-center justify-center cursor-pointer relative
          ${isOpen ? "rotate-90 bg-black" : "rotate-0"}
        `}
      >
        <span
          className={`absolute transition-all duration-300 ${
            isOpen ? "opacity-100 rotate-0 scale-100" : "opacity-0 -rotate-90 scale-50"
          }`}
        >
          <IoClose size={26} />
        </span>
        <span
          className={`absolute transition-all duration-300 ${
            isOpen ? "opacity-0 rotate-90 scale-50" : "opacity-100 rotate-0 scale-100"
          }`}
        >
          <BiCommentDetail size={24} />
        </span>
      </button>
    </div>
  );
};

export default MultiChatFAB;
