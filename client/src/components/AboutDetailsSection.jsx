"use client";

import Image from "next/image";
import aboutImage from "../assets/images/about.png";
import { BiSolidOffer } from "react-icons/bi";
import { FaStar } from "react-icons/fa";
import { AiFillFire } from "react-icons/ai";
import { FiShield, FiTruck, FiHeart } from "react-icons/fi";

const DEFAULT_STORY_HTML =
  "<p>Welcome to <strong>Classy Bazar</strong>! We are a trusted online shopping platform in Bangladesh, bringing essential and trendy products together under one roof with budget-friendly prices and reliable customer service.</p>" +
  "<p>Our goal is not just selling products; we believe in building long-term relationships with every single customer by maintaining proper quality, correct pricing, and on-time delivery.</p>";

const DEFAULT_CARDS = [
  {
    icon: "fire",
    title: "Our Purpose",
    body: "We believe that online shopping should be easy, secure, and hassle-free. That is why we carefully select every single product keeping quality, practical needs, and customer satisfaction in mind.",
  },
  {
    icon: "offer",
    title: "What We Offer",
    body: "• Lifestyle Products\n• Electronics & Gadgets\n• Home & Kitchen Items\n• Fashion & Accessories\n• Islamic Decor & Travel Gear",
  },
  {
    icon: "star",
    title: "Why Classy Bazar?",
    body: "✅ 100% Quality Checked\n✅ Reliable Delivery Service\n✅ Cash on Delivery Facility\n✅ Fast Customer Support",
  },
];

function renderCardIcon(icon) {
  switch (icon) {
    case "fire":
      return <AiFillFire />;
    case "offer":
      return <BiSolidOffer />;
    case "shield":
      return <FiShield />;
    case "truck":
      return <FiTruck />;
    case "heart":
      return <FiHeart />;
    case "star":
    default:
      return <FaStar />;
  }
}

const AboutDetailsSection = ({ about = {} }) => {
  const storyHeading = about.storyHeading || "Our Story";
  const storyHtml = about.storyContent || DEFAULT_STORY_HTML;
  const customImg = about.image || null;
  const imgBgColor = about.imageBgColor || "#fce7f3";
  const cards = Array.isArray(about.cards) && about.cards.length > 0 ? about.cards : DEFAULT_CARDS;
  const showPromise = about.showPromise !== false;
  const promiseHeading = about.promiseHeading || "Our Promise";
  const promiseText =
    about.promiseText ||
    "Authentic products, fair pricing, timely delivery, and respect for our customers. Your trust is our greatest asset. We strive to deliver your products across Bangladesh in the fastest possible time.";

  return (
    <div className="container mx-auto px-4 py-10 md:py-14 space-y-14 md:space-y-20 max-w-7xl">
      <div className="grid grid-cols-1 md:grid-cols-2 gap-8 md:gap-10 items-center">
        <div className="space-y-5">
          <h2 className="text-3xl sm:text-4xl md:text-5xl font-bold tracking-tight text-black">
            {storyHeading}
          </h2>
          <div
            className="prose prose-gray max-w-none space-y-4 text-gray-600 text-sm sm:text-base leading-relaxed"
            dangerouslySetInnerHTML={{ __html: storyHtml }}
          />
        </div>

        <div
          style={{ backgroundColor: imgBgColor }}
          className="w-full max-h-[360px] md:max-h-[480px] rounded-3xl sm:rounded-tl-[240px] sm:rounded-br-[180px] relative overflow-hidden flex items-center justify-center p-4"
        >
          {customImg ? (
            <img
              src={customImg}
              alt={storyHeading}
              className="max-h-[330px] md:max-h-[450px] w-auto object-contain rounded-xl"
            />
          ) : (
            <Image
              src={aboutImage}
              height={609}
              width={705}
              alt={storyHeading}
              className="object-contain max-h-[330px] md:max-h-[450px] w-auto"
            />
          )}
        </div>
      </div>

      {cards.length > 0 && (
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-8 pt-8 md:pt-10 border-t border-gray-100">
          {cards.map((card, idx) => {
            const lines = String(card.body || "")
              .split(/\r?\n/)
              .map((l) => l.trim())
              .filter(Boolean);

            return (
              <div key={idx} className="bg-gray-50 border border-gray-100 p-6 rounded-xl space-y-3">
                <div className="text-2xl" style={{ color: "var(--color-primary, #eb6e1b)" }}>
                  {renderCardIcon(card.icon)}
                </div>
                <h3 className="text-lg font-semibold text-black">{card.title}</h3>
                {lines.length > 1 ? (
                  <ul className="text-sm text-gray-600 space-y-1.5">
                    {lines.map((line, lIdx) => (
                      <li key={lIdx} className="leading-relaxed">
                        {line}
                      </li>
                    ))}
                  </ul>
                ) : (
                  <p className="text-sm text-gray-600 leading-relaxed">{card.body}</p>
                )}
              </div>
            );
          })}
        </div>
      )}

      {showPromise && (
        <div className="bg-gray-50 border border-gray-100 rounded-2xl p-6 sm:p-8 md:p-12 text-center w-full mx-auto space-y-3">
          <h3 className="text-xl font-bold text-[var(--color-primary)]">{promiseHeading}</h3>
          <p className="text-gray-800 max-w-2xl mx-auto text-sm md:text-base leading-relaxed">
            {promiseText}
          </p>
        </div>
      )}
    </div>
  );
};

export default AboutDetailsSection;