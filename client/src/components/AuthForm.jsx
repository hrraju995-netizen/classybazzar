'use client';

import React, { useEffect, useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { FcGoogle } from 'react-icons/fc';
import { FiPhone, FiMail, FiLock, FiUser, FiEye, FiEyeOff, FiShield, FiArrowLeft } from 'react-icons/fi';
import { toast } from 'react-toastify';
import {
  completeOAuthToken,
  getGoogleRedirectUrl,
  login,
  phoneLogin,
  register,
  sendOtp,
} from '@/lib/api/auth';

const BANGLA_DIGITS = {
  '০': '0', '১': '1', '২': '2', '৩': '3', '৪': '4',
  '৫': '5', '৬': '6', '৭': '7', '৮': '8', '৯': '9',
};

function normalizeBdPhone(raw) {
  const ascii = String(raw || '').replace(/[০-৯]/g, (d) => BANGLA_DIGITS[d] || d);
  return ascii.replace(/\D/g, '').replace(/^88(?=01)/, '');
}

export default function AuthForm({ mode = 'login', settings = null }) {
  const router = useRouter();
  const isSignup = mode === 'signup';

  const requireEmailOtp = settings?.auth?.requireEmailOtp !== false;
  const requirePhoneOtp = settings?.auth?.requirePhoneOtp !== false;

  // 'standard' = Email/Phone + Password, 'phone' = Mobile OTP Sign-In / Sign-Up
  const [authTab, setAuthTab] = useState('standard');
  const [loading, setLoading] = useState(false);
  const [googleRedirecting, setGoogleRedirecting] = useState(false);
  const [showPassword, setShowPassword] = useState(false);

  // Standard form state
  const [name, setName] = useState('');
  const [identifier, setIdentifier] = useState('');
  const [password, setPassword] = useState('');

  // Quick Phone Sign-In state
  const [phone, setPhone] = useState('');
  const [phoneName, setPhoneName] = useState('');

  // OTP state (shared clearly per flow)
  const [otpStep, setOtpStep] = useState(false);
  const [otpCode, setOtpCode] = useState('');
  const [otpDestination, setOtpDestination] = useState('');
  const [otpCooldown, setOtpCooldown] = useState(0);

  // Countdown timer for Resend OTP
  useEffect(() => {
    if (otpCooldown <= 0) return;
    const t = setInterval(() => {
      setOtpCooldown((prev) => (prev > 1 ? prev - 1 : 0));
    }, 1000);
    return () => clearInterval(t);
  }, [otpCooldown]);

  // Handle 1-Click Google OAuth callback token or error in URL
  useEffect(() => {
    if (typeof window === 'undefined') return;
    const params = new URLSearchParams(window.location.search);
    const googleToken = params.get('google_token');
    const googleError = params.get('google_error');

    if (googleToken) {
      setLoading(true);
      completeOAuthToken(googleToken)
        .then(() => {
          toast.success('Signed in with Google successfully!');
          router.replace('/user/profile');
          router.refresh();
        })
        .catch(() => {
          toast.error('Could not complete Google sign-in. Please try again.');
          setLoading(false);
        });
      return;
    }

    if (googleError) {
      if (googleError === 'not_configured') {
        toast.info('Google 1-Click Sign-In requires Google Client ID & Secret in Admin Panel → Site Settings → Auth, Google & OTP.');
      } else if (googleError !== 'cancelled') {
        toast.error('Google sign-in could not be completed. Please try again.');
      }
      const cleanUrl = window.location.pathname;
      window.history.replaceState({}, '', cleanUrl);
    }
  }, [router]);

  const resetOtpFlow = () => {
    setOtpStep(false);
    setOtpCode('');
    setOtpDestination('');
  };

  const handleSendStandardSignupOtp = async () => {
    const trimmed = identifier.trim();
    const isEmail = trimmed.includes('@');
    if (!name.trim()) {
      toast.error('Please enter your full name.');
      return;
    }
    if (!trimmed) {
      toast.error('Please enter your email address or Bangladeshi mobile number.');
      return;
    }
    if (!isEmail && !/^01[3-9]\d{8}$/.test(normalizeBdPhone(trimmed))) {
      toast.error('Enter a valid email address or 11-digit Bangladeshi mobile number (017XXXXXXXX).');
      return;
    }
    if (!password || password.length < 6) {
      toast.error('Password must be at least 6 characters.');
      return;
    }

    setLoading(true);
    try {
      const res = await sendOtp({
        identifier: isEmail ? trimmed : normalizeBdPhone(trimmed),
        purpose: 'register',
      });
      setOtpDestination(res?.destination || trimmed);
      setOtpStep(true);
      setOtpCooldown(45);
      toast.success(res?.message || '6-digit OTP code sent!');
    } catch (err) {
      const firstErr = Object.values(err?.errors || {}).flat().find(Boolean);
      toast.error(firstErr || err?.message || 'Failed to send OTP code.');
    } finally {
      setLoading(false);
    }
  };

  const handleStandardSubmit = async (e) => {
    e.preventDefault();
    if (!identifier.trim() || !password) {
      toast.error('Please enter your email/phone number and password.');
      return;
    }

    if (!isSignup) {
      setLoading(true);
      try {
        await login(identifier.trim(), password);
        toast.success('Signed in successfully!');
        router.push('/user/profile');
        router.refresh();
      } catch (err) {
        const firstErr = Object.values(err?.errors || {}).flat().find(Boolean);
        toast.error(firstErr || err?.message || 'Invalid email/phone or password.');
      } finally {
        setLoading(false);
      }
      return;
    }

    // Signup mode
    if (!name.trim()) {
      toast.error('Please enter your full name.');
      return;
    }

    const trimmed = identifier.trim();
    const isEmail = trimmed.includes('@');
    const needsOtp = isEmail ? requireEmailOtp : requirePhoneOtp;

    if (needsOtp && !otpStep) {
      await handleSendStandardSignupOtp();
      return;
    }

    if (needsOtp && otpCode.replace(/\D/g, '').length !== 6) {
      toast.error('Please enter the 6-digit OTP verification code.');
      return;
    }

    setLoading(true);
    try {
      await register({
        name: name.trim(),
        ...(isEmail ? { email: trimmed } : { phone: normalizeBdPhone(trimmed) }),
        password,
        password_confirmation: password,
        otp_code: needsOtp ? otpCode.trim() : undefined,
      });
      toast.success('Account verified and created successfully!');
      router.push('/user/profile');
      router.refresh();
    } catch (err) {
      const firstErr = Object.values(err?.errors || {}).flat().find(Boolean);
      toast.error(firstErr || err?.message || 'Verification failed. Please check your OTP code.');
    } finally {
      setLoading(false);
    }
  };

  const handleSendPhoneTabOtp = async () => {
    const cleanPhone = normalizeBdPhone(phone);
    if (!/^01[3-9]\d{8}$/.test(cleanPhone)) {
      toast.error('Please enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678).');
      return;
    }

    setLoading(true);
    try {
      const res = await sendOtp({
        identifier: cleanPhone,
        purpose: 'phone_login',
      });
      setOtpDestination(res?.destination || cleanPhone);
      setOtpStep(true);
      setOtpCooldown(45);
      toast.success(res?.message || '6-digit SMS OTP sent!');
    } catch (err) {
      const firstErr = Object.values(err?.errors || {}).flat().find(Boolean);
      toast.error(firstErr || err?.message || 'Could not send SMS OTP.');
    } finally {
      setLoading(false);
    }
  };

  const handlePhoneSubmit = async (e) => {
    e.preventDefault();
    const cleanPhone = normalizeBdPhone(phone);
    if (!/^01[3-9]\d{8}$/.test(cleanPhone)) {
      toast.error('Please enter a valid 11-digit Bangladeshi mobile number (e.g. 01712345678).');
      return;
    }

    if (requirePhoneOtp && !otpStep) {
      await handleSendPhoneTabOtp();
      return;
    }

    if (requirePhoneOtp && otpCode.replace(/\D/g, '').length !== 6) {
      toast.error('Please enter the 6-digit SMS OTP code.');
      return;
    }

    setLoading(true);
    try {
      await phoneLogin({
        phone: cleanPhone,
        name: phoneName.trim() || undefined,
        otp_code: requirePhoneOtp ? otpCode.trim() : undefined,
      });
      toast.success('Signed in with mobile number!');
      router.push('/user/profile');
      router.refresh();
    } catch (err) {
      const firstErr = Object.values(err?.errors || {}).flat().find(Boolean);
      toast.error(firstErr || err?.message || 'Could not verify mobile OTP.');
    } finally {
      setLoading(false);
    }
  };

  const handleOneClickGoogle = () => {
    setGoogleRedirecting(true);
    window.location.href = getGoogleRedirectUrl(mode);
  };

  const trimmedIdentifier = identifier.trim();
  const isEmailInput = trimmedIdentifier.includes('@');
  const signupNeedsOtp = isSignup && (isEmailInput || !trimmedIdentifier ? requireEmailOtp : requirePhoneOtp);

  return (
    <div className="w-full max-w-[500px]">
      <h2 className="text-[28px] md:text-[36px] font-semibold text-black font-inter leading-tight">
        {isSignup ? 'Create an account' : 'Log in to Classy Bazar'}
      </h2>
      <p className="mt-2 text-[14px] md:text-[16px] text-gray-600 font-poppins">
        {isSignup
          ? 'Verified signup with Email OTP, Mobile SMS OTP, or 1-Click Google'
          : 'Sign in using your Email, Phone Number, or 1-Click Google account'}
      </p>

      {/* Sign-in Method Tabs */}
      <div className="mt-6 grid grid-cols-2 gap-2 rounded-xl bg-gray-100 p-1.5 font-poppins text-xs sm:text-sm">
        <button
          type="button"
          onClick={() => {
            setAuthTab('standard');
            resetOtpFlow();
          }}
          className={`flex items-center justify-center gap-2 rounded-lg py-2.5 font-medium transition cursor-pointer ${
            authTab === 'standard'
              ? 'bg-white text-gray-900 shadow-sm'
              : 'text-gray-600 hover:text-gray-900'
          }`}
        >
          <FiMail size={16} />
          <span>{isSignup ? 'Email / Password' : 'Email or Phone'}</span>
        </button>
        <button
          type="button"
          onClick={() => {
            setAuthTab('phone');
            resetOtpFlow();
          }}
          className={`flex items-center justify-center gap-2 rounded-lg py-2.5 font-medium transition cursor-pointer ${
            authTab === 'phone'
              ? 'bg-white text-gray-900 shadow-sm'
              : 'text-gray-600 hover:text-gray-900'
          }`}
        >
          <FiPhone size={16} />
          <span>Phone OTP</span>
        </button>
      </div>

      {authTab === 'standard' ? (
        <form onSubmit={handleStandardSubmit} className="mt-7 space-y-6 font-poppins">
          {!otpStep ? (
            <>
              {isSignup && (
                <div>
                  <label className="mb-1.5 block text-xs font-medium text-gray-500">Full Name</label>
                  <div className="relative">
                    <input
                      type="text"
                      value={name}
                      onChange={(e) => setName(e.target.value)}
                      placeholder="Enter your full name"
                      className="w-full border-b border-gray-300 pb-2.5 pr-8 outline-none text-[15px] focus:border-[var(--color-primary)]"
                      required
                    />
                    <FiUser className="absolute right-1 top-1 text-gray-400" size={17} />
                  </div>
                </div>
              )}

              <div>
                <label className="mb-1.5 block text-xs font-medium text-gray-500">
                  {isSignup ? 'Email Address (or Mobile Number)' : 'Email or Phone Number'}
                </label>
                <div className="relative">
                  <input
                    type="text"
                    value={identifier}
                    onChange={(e) => setIdentifier(e.target.value)}
                    placeholder="example@gmail.com or 017XXXXXXXX"
                    className="w-full border-b border-gray-300 pb-2.5 pr-8 outline-none text-[15px] focus:border-[var(--color-primary)]"
                    required
                  />
                  <FiMail className="absolute right-1 top-1 text-gray-400" size={17} />
                </div>
              </div>

              <div>
                <label className="mb-1.5 block text-xs font-medium text-gray-500">Password</label>
                <div className="relative">
                  <input
                    type={showPassword ? 'text' : 'password'}
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    placeholder="Enter password (min 6 characters)"
                    className="w-full border-b border-gray-300 pb-2.5 pr-10 outline-none text-[15px] focus:border-[var(--color-primary)]"
                    required
                  />
                  <button
                    type="button"
                    onClick={() => setShowPassword((prev) => !prev)}
                    className="absolute right-1 top-0.5 p-1 text-gray-400 hover:text-gray-700 cursor-pointer"
                    aria-label={showPassword ? 'Hide password' : 'Show password'}
                  >
                    {showPassword ? <FiEyeOff size={17} /> : <FiEye size={17} />}
                  </button>
                </div>
              </div>
            </>
          ) : (
            <div className="rounded-2xl border border-orange-200 bg-orange-50/60 p-5 space-y-4">
              <div className="flex items-start justify-between gap-2">
                <div className="flex items-center gap-2.5">
                  <div className="flex h-9 w-9 items-center justify-center rounded-full bg-[var(--color-primary)] text-white">
                    <FiShield size={18} />
                  </div>
                  <div>
                    <h4 className="text-sm font-semibold text-gray-900">Verify 6-Digit OTP Code</h4>
                    <p className="text-xs text-gray-600">
                      Code sent to <strong>{otpDestination || identifier}</strong>
                    </p>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={resetOtpFlow}
                  className="inline-flex items-center gap-1 text-xs font-medium text-gray-600 hover:text-black cursor-pointer"
                >
                  <FiArrowLeft size={13} /> Change
                </button>
              </div>

              <div>
                <input
                  type="text"
                  inputMode="numeric"
                  maxLength={6}
                  value={otpCode}
                  onChange={(e) => setOtpCode(e.target.value.replace(/[^\d০-৯]/g, ''))}
                  placeholder="Enter 6-digit OTP"
                  className="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-center text-xl font-bold tracking-[0.35em] text-gray-900 outline-none focus:border-[var(--color-primary)]"
                  autoFocus
                  required
                />
              </div>

              <div className="flex items-center justify-between text-xs text-gray-500">
                <span>Valid for 10 minutes</span>
                <button
                  type="button"
                  disabled={otpCooldown > 0 || loading}
                  onClick={handleSendStandardSignupOtp}
                  className="font-semibold text-[var(--color-primary)] disabled:text-gray-400 cursor-pointer disabled:cursor-not-allowed"
                >
                  {otpCooldown > 0 ? `Resend OTP in ${otpCooldown}s` : 'Resend OTP'}
                </button>
              </div>
            </div>
          )}

          <button
            type="submit"
            disabled={loading || googleRedirecting}
            className="cursor-pointer text-[15px] font-medium w-full bg-[var(--color-button)] text-white py-3.5 rounded-lg hover:bg-black transition disabled:opacity-60"
          >
            {loading
              ? 'Please wait...'
              : !isSignup
                ? 'Log In'
                : otpStep
                  ? 'Verify OTP & Create Account'
                  : signupNeedsOtp
                    ? 'Send OTP Verification Code'
                    : 'Create Account'}
          </button>
        </form>
      ) : (
        <form onSubmit={handlePhoneSubmit} className="mt-7 space-y-6 font-poppins">
          {!otpStep ? (
            <>
              <div>
                <label className="mb-1.5 block text-xs font-medium text-gray-500">
                  Mobile Phone Number (Bangladesh)
                </label>
                <div className="relative">
                  <input
                    type="tel"
                    value={phone}
                    onChange={(e) => setPhone(e.target.value)}
                    placeholder="017XXXXXXXX"
                    className="w-full border-b border-gray-300 pb-2.5 pr-8 outline-none text-[15px] focus:border-[var(--color-primary)]"
                    required
                  />
                  <FiPhone className="absolute right-1 top-1 text-gray-400" size={17} />
                </div>
                <p className="mt-1.5 text-xs text-gray-400">
                  {requirePhoneOtp
                    ? 'We will send a 6-digit SMS OTP code to verify your mobile number.'
                    : 'Sign in or create an account using your 11-digit mobile number.'}
                </p>
              </div>

              <div>
                <label className="mb-1.5 block text-xs font-medium text-gray-500">
                  Your Name (for new customers)
                </label>
                <div className="relative">
                  <input
                    type="text"
                    value={phoneName}
                    onChange={(e) => setPhoneName(e.target.value)}
                    placeholder="e.g. Rahim Uddin"
                    className="w-full border-b border-gray-300 pb-2.5 pr-8 outline-none text-[15px] focus:border-[var(--color-primary)]"
                  />
                  <FiUser className="absolute right-1 top-1 text-gray-400" size={17} />
                </div>
              </div>
            </>
          ) : (
            <div className="rounded-2xl border border-orange-200 bg-orange-50/60 p-5 space-y-4">
              <div className="flex items-start justify-between gap-2">
                <div className="flex items-center gap-2.5">
                  <div className="flex h-9 w-9 items-center justify-center rounded-full bg-[var(--color-primary)] text-white">
                    <FiShield size={18} />
                  </div>
                  <div>
                    <h4 className="text-sm font-semibold text-gray-900">Enter Mobile SMS OTP</h4>
                    <p className="text-xs text-gray-600">
                      6-digit code sent to <strong>{otpDestination || phone}</strong>
                    </p>
                  </div>
                </div>
                <button
                  type="button"
                  onClick={resetOtpFlow}
                  className="inline-flex items-center gap-1 text-xs font-medium text-gray-600 hover:text-black cursor-pointer"
                >
                  <FiArrowLeft size={13} /> Change
                </button>
              </div>

              <input
                type="text"
                inputMode="numeric"
                maxLength={6}
                value={otpCode}
                onChange={(e) => setOtpCode(e.target.value.replace(/[^\d০-৯]/g, ''))}
                placeholder="Enter 6-digit OTP"
                className="w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-center text-xl font-bold tracking-[0.35em] text-gray-900 outline-none focus:border-[var(--color-primary)]"
                autoFocus
                required
              />

              <div className="flex items-center justify-between text-xs text-gray-500">
                <span>Valid for 10 minutes</span>
                <button
                  type="button"
                  disabled={otpCooldown > 0 || loading}
                  onClick={handleSendPhoneTabOtp}
                  className="font-semibold text-[var(--color-primary)] disabled:text-gray-400 cursor-pointer disabled:cursor-not-allowed"
                >
                  {otpCooldown > 0 ? `Resend OTP in ${otpCooldown}s` : 'Resend OTP'}
                </button>
              </div>
            </div>
          )}

          <button
            type="submit"
            disabled={loading || googleRedirecting}
            className="cursor-pointer text-[15px] font-medium w-full bg-[var(--color-button)] text-white py-3.5 rounded-lg hover:bg-black transition disabled:opacity-60"
          >
            {loading
              ? 'Please wait...'
              : otpStep
                ? 'Verify OTP & Continue'
                : requirePhoneOtp
                  ? 'Send SMS OTP Code'
                  : 'Continue with Phone Number'}
          </button>
        </form>
      )}

      {/* Divider */}
      <div className="my-5 flex items-center gap-3">
        <span className="h-px flex-1 bg-gray-200" />
        <span className="text-xs uppercase tracking-wider text-gray-400 font-poppins">OR</span>
        <span className="h-px flex-1 bg-gray-200" />
      </div>

      {/* 1-Click Direct Google OAuth Button (No Popup Form) */}
      <button
        type="button"
        onClick={handleOneClickGoogle}
        disabled={loading || googleRedirecting}
        className="cursor-pointer text-[15px] font-poppins w-full border border-gray-300 py-3.5 rounded-lg flex items-center justify-center gap-3 hover:bg-gray-50 transition disabled:opacity-60"
      >
        <FcGoogle size={23} />
        <span>
          {googleRedirecting
            ? 'Redirecting to Google...'
            : isSignup
              ? 'Continue with Google'
              : 'Continue with Google'}
        </span>
      </button>

      {/* Footer Switch Link */}
      <p className="mt-6 text-center text-[14px] text-gray-600 font-poppins">
        {isSignup ? (
          <>
            Already have an account?{' '}
            <Link href="/login" className="font-semibold text-[var(--color-primary)] hover:text-black underline">
              Log in
            </Link>
          </>
        ) : (
          <>
            Don&apos;t have an account?{' '}
            <Link href="/signup" className="font-semibold text-[var(--color-primary)] hover:text-black underline">
              Create an account
            </Link>
          </>
        )}
      </p>
    </div>
  );
}
