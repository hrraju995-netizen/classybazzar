'use client';

import { useState } from 'react';
import { FiChevronDown, FiHelpCircle } from 'react-icons/fi';

export default function FaqAccordion({ faqs = [] }) {
  const [openIndex, setOpenIndex] = useState(0);

  if (!Array.isArray(faqs) || faqs.length === 0) {
    return null;
  }

  return (
    <div className='max-w-3xl mx-auto space-y-3.5'>
      {faqs.map((item, idx) => {
        const isOpen = openIndex === idx;
        return (
          <div
            key={idx}
            className={`rounded-2xl border transition-all overflow-hidden bg-white ${
              isOpen
                ? 'border-[var(--color-primary,#eb6e1b)] shadow-md'
                : 'border-gray-200 hover:border-gray-300 shadow-2xs'
            }`}
          >
            <button
              type='button'
              onClick={() => setOpenIndex(isOpen ? -1 : idx)}
              className='w-full px-5 py-4 sm:px-6 sm:py-5 flex items-center justify-between gap-4 text-left cursor-pointer'
            >
              <div className='flex items-center gap-3 min-w-0'>
                <span
                  className='w-7 h-7 rounded-full flex items-center justify-center shrink-0 text-white text-xs font-bold'
                  style={{ backgroundColor: 'var(--color-primary, #eb6e1b)' }}
                >
                  <FiHelpCircle size={15} />
                </span>
                <span className='font-semibold text-sm sm:text-base text-gray-900 leading-snug'>
                  {item.question}
                </span>
              </div>
              <FiChevronDown
                size={20}
                className={`shrink-0 text-gray-500 transition-transform duration-200 ${
                  isOpen ? 'rotate-180 text-[var(--color-primary,#eb6e1b)]' : ''
                }`}
              />
            </button>

            <div
              className={`grid transition-all duration-200 ease-out ${
                isOpen ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'
              }`}
            >
              <div className='overflow-hidden'>
                <div className='px-5 pb-5 sm:px-6 sm:pb-6 pt-1 pl-14 sm:pl-16 text-sm sm:text-base text-gray-600 leading-relaxed border-t border-gray-100 whitespace-pre-line'>
                  {item.answer}
                </div>
              </div>
            </div>
          </div>
        );
      })}
    </div>
  );
}
