import { useState, useRef, useEffect } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import JobifyLayout from '@/Layouts/JobifyLayout';

function timeAgo(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    const diff = Math.floor((Date.now() - d) / 1000);
    if (diff < 60) return 'just now';
    if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
    return d.toLocaleDateString();
}

function candidateName(c) {
    if (!c) return 'Candidate';
    const u = c.user;
    if (!u) return 'Candidate';
    return (`${u.first_name ?? ''} ${u.last_name ?? ''}`).trim() || u.email;
}

export default function Messages({ threads, activeThread, threadMessages, selectedId }) {
    const [body, setBody] = useState('');
    const bottomRef = useRef(null);

    useEffect(() => { bottomRef.current?.scrollIntoView({ behavior: 'smooth' }); }, [threadMessages]);

    function send(e) {
        e.preventDefault();
        if (!body.trim() || !activeThread) return;
        router.post('/employer/messages', {
            body,
            candidate_profile_id: activeThread.id,
        }, { onSuccess: () => setBody(''), preserveScroll: true });
    }

    return (
        <JobifyLayout title="Messages" noPadding>
            <div className="flex h-[calc(100vh-60px)]">
                {/* Thread list */}
                <div className="w-72 flex-shrink-0 border-r border-gray-200 bg-white overflow-y-auto">
                    <div className="px-4 py-4 border-b border-gray-100">
                        <h2 className="text-sm font-bold text-gray-900">Messages</h2>
                    </div>
                    {threads.length === 0 && (
                        <div className="p-6 text-center text-xs text-gray-400">No conversations yet.</div>
                    )}
                    {threads.map(t => (
                        <Link key={t.candidate_profile_id}
                            href={`/employer/messages?candidate=${t.candidate_profile_id}`}
                            className={`flex items-center gap-3 px-4 py-3 border-b border-gray-50 hover:bg-gray-50 transition ${String(selectedId) === String(t.candidate_profile_id) ? 'bg-purple-50' : ''}`}>
                            <div className="h-9 w-9 rounded-xl flex-shrink-0 overflow-hidden flex items-center justify-center font-bold text-white text-xs" style={{ background: 'linear-gradient(135deg,#38009A,#9E0059)' }}>
                                {t.candidate?.photo_path
                                    ? <img src={`/storage/${t.candidate.photo_path}`} className="w-full h-full object-cover" alt="" />
                                    : (candidateName(t.candidate)?.[0] ?? 'C')}
                            </div>
                            <div className="min-w-0 flex-1">
                                <div className="text-xs font-semibold text-gray-900 truncate">{candidateName(t.candidate)}</div>
                                <div className="text-[11px] text-gray-400">{timeAgo(t.last_at)}</div>
                            </div>
                        </Link>
                    ))}
                </div>

                {/* Chat area */}
                <div className="flex-1 flex flex-col bg-gray-50">
                    {!activeThread ? (
                        <div className="flex-1 flex items-center justify-center flex-col gap-2 text-gray-400 text-sm">
                            <span>Select a conversation or</span>
                            <Link href="/employer/candidates" className="text-purple-600 underline font-medium">search candidates</Link>
                            <span>to start one.</span>
                        </div>
                    ) : (
                        <>
                            {/* Header */}
                            <div className="px-6 py-3.5 bg-white border-b border-gray-200 flex items-center gap-3">
                                <div className="h-8 w-8 rounded-lg overflow-hidden flex items-center justify-center font-bold text-white text-xs flex-shrink-0" style={{ background: 'linear-gradient(135deg,#38009A,#9E0059)' }}>
                                    {activeThread.photo_path
                                        ? <img src={`/storage/${activeThread.photo_path}`} className="w-full h-full object-cover" alt="" />
                                        : (candidateName(activeThread)?.[0] ?? 'C')}
                                </div>
                                <div>
                                    <div className="text-sm font-semibold text-gray-900">{candidateName(activeThread)}</div>
                                    {activeThread.headline && <div className="text-xs text-gray-400">{activeThread.headline}</div>}
                                </div>
                            </div>

                            {/* Messages */}
                            <div className="flex-1 overflow-y-auto px-6 py-4 space-y-3">
                                {threadMessages.length === 0 && (
                                    <div className="text-center text-xs text-gray-400 mt-8">No messages yet. Say hello!</div>
                                )}
                                {threadMessages.map(msg => (
                                    <div key={msg.id} className={`flex ${msg.sender_type === 'employer' ? 'justify-end' : 'justify-start'}`}>
                                        <div className={`max-w-xs lg:max-w-md px-4 py-2.5 rounded-2xl text-sm leading-relaxed ${
                                            msg.sender_type === 'employer'
                                                ? 'text-white rounded-br-sm'
                                                : 'bg-white text-gray-800 border border-gray-100 shadow-sm rounded-bl-sm'
                                        }`} style={msg.sender_type === 'employer' ? { background: 'linear-gradient(135deg,#38009A,#9E0059)' } : {}}>
                                            {msg.body}
                                            <div className={`text-[10px] mt-1 ${msg.sender_type === 'employer' ? 'text-purple-200' : 'text-gray-400'}`}>
                                                {timeAgo(msg.created_at)}
                                            </div>
                                        </div>
                                    </div>
                                ))}
                                <div ref={bottomRef} />
                            </div>

                            {/* Input */}
                            <form onSubmit={send} className="px-6 py-4 bg-white border-t border-gray-200 flex gap-3">
                                <input value={body} onChange={e => setBody(e.target.value)}
                                    placeholder="Type a message..."
                                    className="flex-1 rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-purple-300" />
                                <button type="submit" disabled={!body.trim()}
                                    className="rounded-xl px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-40 transition hover:opacity-90" style={{ background: 'linear-gradient(135deg,#38009A,#9E0059)' }}>
                                    Send
                                </button>
                            </form>
                        </>
                    )}
                </div>
            </div>
        </JobifyLayout>
    );
}
