import JobifyPublicLayout from '../../Layouts/JobifyPublicLayout';
import { Link } from '@inertiajs/react';

const BRAND = 'linear-gradient(135deg, #38009A, #9E0059)';

const STATS = [
    { number: '10,000+', label: 'Jobs Posted' },
    { number: '5,000+',  label: 'Candidates Hired' },
    { number: '500+',    label: 'Companies Trust Us' },
    { number: '98%',     label: 'Satisfaction Rate' },
];

const VALUES = [
    {
        icon: (
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="w-6 h-6">
                <path strokeLinecap="round" strokeLinejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        ),
        title: 'Trust & Transparency',
        body: 'Every job post is reviewed. Every employer is verified. We believe job seekers deserve to know exactly what they\'re applying for.',
    },
    {
        icon: (
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="w-6 h-6">
                <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
            </svg>
        ),
        title: 'AI That Works For You',
        body: 'Our AI doesn\'t just match keywords — it understands your skills, experience, and goals to surface opportunities that actually fit.',
    },
    {
        icon: (
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="w-6 h-6">
                <path strokeLinecap="round" strokeLinejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
            </svg>
        ),
        title: 'People First',
        body: 'Behind every application is a person with ambitions. We build tools that treat candidates as more than a resume.',
    },
    {
        icon: (
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" className="w-6 h-6">
                <path strokeLinecap="round" strokeLinejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" />
            </svg>
        ),
        title: 'Built for Pakistan',
        body: 'Designed around the realities of the local job market — the industries, the culture, and the career paths that matter here.',
    },
];

const TEAM = [
    { name: 'Umer Farooq',   role: 'Founder & Lead Developer',  img: null },
    { name: 'Team Member',   role: 'UI/UX Designer',             img: null },
    { name: 'Team Member',   role: 'Backend Engineer',           img: null },
];

export default function About() {
    return (
        <JobifyPublicLayout>
            {/* ── Hero ──────────────────────────────────────────── */}
            <section className="relative overflow-hidden bg-white pt-20 pb-24">
                <div className="absolute inset-0 pointer-events-none">
                    <div className="absolute -top-32 -left-32 w-[500px] h-[500px] rounded-full opacity-10"
                        style={{ background: 'radial-gradient(circle, #38009A, transparent)' }} />
                    <div className="absolute -bottom-32 -right-32 w-[400px] h-[400px] rounded-full opacity-10"
                        style={{ background: 'radial-gradient(circle, #9E0059, transparent)' }} />
                </div>
                <div className="max-w-5xl mx-auto px-6 text-center relative">
                    <span className="inline-block text-xs font-semibold tracking-widest uppercase px-4 py-1.5 rounded-full mb-6"
                        style={{ background: '#F3EEFF', color: '#38009A' }}>
                        Our Story
                    </span>
                    <h1 className="text-5xl md:text-6xl font-bold text-gray-900 leading-tight mb-6">
                        Hiring should feel<br />
                        <span style={{ backgroundImage: BRAND, WebkitBackgroundClip: 'text', WebkitTextFillColor: 'transparent' }}>
                            human again.
                        </span>
                    </h1>
                    <p className="text-lg text-gray-500 max-w-2xl mx-auto leading-relaxed">
                        Jobify was built out of frustration with how broken the hiring process felt — for both sides.
                        We set out to fix that by putting smart technology in service of real people.
                    </p>
                </div>
            </section>

            {/* ── Full-width image placeholder ─────────────────── */}
            <section className="w-full">
                <div className="h-[420px] bg-gray-100 flex items-center justify-center border-y border-gray-200">
                    <div className="text-center text-gray-400">
                        <svg className="w-12 h-12 mx-auto mb-3 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M13.5 12h.008v.008H13.5V12zm0 0H12m1.5 0a1.5 1.5 0 10-3 0 1.5 1.5 0 003 0zM3 20.25h18A2.25 2.25 0 0023.25 18V6A2.25 2.25 0 0021 3.75H3A2.25 2.25 0 00.75 6v12A2.25 2.25 0 003 20.25z" />
                        </svg>
                        <p className="text-sm font-medium">Add your team / office photo here</p>
                    </div>
                </div>
            </section>

            {/* ── Stats ─────────────────────────────────────────── */}
            <section className="py-16 bg-white border-b border-gray-100">
                <div className="max-w-5xl mx-auto px-6">
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-8">
                        {STATS.map(s => (
                            <div key={s.label} className="text-center">
                                <p className="text-4xl font-bold text-gray-900 mb-1"
                                    style={{ backgroundImage: BRAND, WebkitBackgroundClip: 'text', WebkitTextFillColor: 'transparent' }}>
                                    {s.number}
                                </p>
                                <p className="text-sm text-gray-500">{s.label}</p>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            {/* ── Mission ───────────────────────────────────────── */}
            <section className="py-24 bg-gray-50">
                <div className="max-w-5xl mx-auto px-6">
                    <div className="grid md:grid-cols-2 gap-16 items-center">
                        <div>
                            <span className="text-xs font-semibold tracking-widest uppercase" style={{ color: '#9E0059' }}>
                                Why We Exist
                            </span>
                            <h2 className="text-4xl font-bold text-gray-900 mt-3 mb-6 leading-snug">
                                We built the platform we wished existed.
                            </h2>
                            <p className="text-gray-500 leading-relaxed mb-5">
                                Most job boards are just search engines with filters. They show you hundreds of listings
                                and leave you to figure out the rest. We thought there was a better way.
                            </p>
                            <p className="text-gray-500 leading-relaxed mb-5">
                                Jobify uses AI to close the gap between what employers need and what candidates offer —
                                so you spend less time applying to the wrong things and more time landing the right ones.
                            </p>
                            <p className="text-gray-500 leading-relaxed">
                                Whether you're a fresh graduate or a seasoned professional, you deserve a platform that
                                takes your career seriously. That's what we're building.
                            </p>
                        </div>

                        {/* Image placeholder */}
                        <div className="h-[380px] rounded-2xl bg-gray-100 border border-gray-200 flex items-center justify-center">
                            <div className="text-center text-gray-400">
                                <svg className="w-10 h-10 mx-auto mb-2 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M13.5 12h.008v.008H13.5V12z" />
                                </svg>
                                <p className="text-xs">Add image here</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* ── Values ────────────────────────────────────────── */}
            <section className="py-24 bg-white">
                <div className="max-w-5xl mx-auto px-6">
                    <div className="text-center mb-14">
                        <span className="text-xs font-semibold tracking-widest uppercase" style={{ color: '#9E0059' }}>What Drives Us</span>
                        <h2 className="text-4xl font-bold text-gray-900 mt-3">Our values aren't a wall poster.</h2>
                        <p className="text-gray-500 mt-3 max-w-xl mx-auto">They're the decisions we make every day — in what we build, what we don't, and how we treat people.</p>
                    </div>
                    <div className="grid md:grid-cols-2 gap-6">
                        {VALUES.map(v => (
                            <div key={v.title} className="flex gap-5 p-7 rounded-2xl border border-gray-100 hover:border-purple-100 hover:shadow-sm transition-all">
                                <div className="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0"
                                    style={{ background: '#F3EEFF', color: '#38009A' }}>
                                    {v.icon}
                                </div>
                                <div>
                                    <h3 className="font-semibold text-gray-900 mb-2">{v.title}</h3>
                                    <p className="text-sm text-gray-500 leading-relaxed">{v.body}</p>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            {/* ── Team ──────────────────────────────────────────── */}
            <section className="py-24 bg-gray-50">
                <div className="max-w-5xl mx-auto px-6">
                    <div className="text-center mb-14">
                        <span className="text-xs font-semibold tracking-widest uppercase" style={{ color: '#9E0059' }}>The People</span>
                        <h2 className="text-4xl font-bold text-gray-900 mt-3">Built by a small team<br />with a big idea.</h2>
                    </div>
                    <div className="grid md:grid-cols-3 gap-8">
                        {TEAM.map((member, i) => (
                            <div key={i} className="text-center">
                                {/* Photo placeholder */}
                                <div className="w-28 h-28 rounded-2xl bg-gray-200 mx-auto mb-5 flex items-center justify-center border border-gray-200">
                                    <svg className="w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="1.5" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                    </svg>
                                </div>
                                <h3 className="font-semibold text-gray-900">{member.name}</h3>
                                <p className="text-sm text-gray-500 mt-1">{member.role}</p>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            {/* ── CTA ───────────────────────────────────────────── */}
            <section className="py-24 bg-white">
                <div className="max-w-3xl mx-auto px-6 text-center">
                    <h2 className="text-4xl font-bold text-gray-900 mb-4">Ready to find your next opportunity?</h2>
                    <p className="text-gray-500 mb-10 text-lg">Join thousands of professionals already using Jobify to build the careers they actually want.</p>
                    <div className="flex flex-col sm:flex-row gap-4 justify-center">
                        <Link href="/find-jobs"
                            className="px-8 py-3.5 rounded-xl text-white font-semibold text-sm transition hover:opacity-90"
                            style={{ background: BRAND }}>
                            Browse Jobs
                        </Link>
                        <Link href="/"
                            className="px-8 py-3.5 rounded-xl font-semibold text-sm border-2 border-gray-200 text-gray-700 hover:border-purple-200 transition">
                            Post a Job
                        </Link>
                    </div>
                </div>
            </section>
        </JobifyPublicLayout>
    );
}
