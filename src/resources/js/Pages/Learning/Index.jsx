import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import {
    clearLocalLearningData,
    clearSession,
    createClientUuid,
    enqueueAttemptSync,
    flushAttemptSyncQueue,
    formatSavedAt,
    loadQuestionPack,
    loadSession,
    loadTodaySet,
    pendingSyncCount,
    registerLearningServiceWorker,
    saveQuestionPack,
    saveSession,
    saveTodaySet,
    warmLearningOfflineCache,
} from '@/learning/offline';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';

function shuffleChoices(choices) {
    const next = [...(choices ?? [])];
    for (let i = next.length - 1; i > 0; i -= 1) {
        const j = Math.floor(Math.random() * (i + 1));
        [next[i], next[j]] = [next[j], next[i]];
    }
    return next;
}

const PHASE = {
    lobby: 'lobby',
    quiz: 'quiz',
    result: 'result',
};

function choiceLetter(id) {
    return String(id || '').toUpperCase();
}

function useOnline() {
    const [online, setOnline] = useState(
        typeof navigator === 'undefined' ? true : navigator.onLine,
    );

    useEffect(() => {
        const on = () => setOnline(true);
        const off = () => setOnline(false);
        window.addEventListener('online', on);
        window.addEventListener('offline', off);
        return () => {
            window.removeEventListener('online', on);
            window.removeEventListener('offline', off);
        };
    }, []);

    return online;
}

function TagList({ tags }) {
    if (!tags?.length) {
        return null;
    }

    return (
        <div className="flex flex-wrap gap-1.5">
            {tags.map((tag) => (
                <span
                    key={tag}
                    className="rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                >
                    {tag}
                </span>
            ))}
        </div>
    );
}

function StatusPill({ online, savedAt }) {
    return (
        <div className="flex flex-wrap items-center gap-2 text-xs">
            <span
                className={`inline-flex items-center rounded-full px-2.5 py-1 font-semibold ${
                    online
                        ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200'
                        : 'bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-100'
                }`}
            >
                {online ? 'オンライン' : 'オフライン'}
            </span>
            {savedAt && (
                <span className="text-slate-500 dark:text-slate-400">
                    端末キャッシュ {formatSavedAt(savedAt)}
                </span>
            )}
        </div>
    );
}

function WeaknessPanel({ summary }) {
    const weakTags = summary?.weak_tags ?? [];
    const dueCount = summary?.due_count ?? 0;

    return (
        <div className="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 dark:border-slate-700 dark:bg-slate-950/60">
            <div className="flex items-center justify-between gap-3 text-sm">
                <span className="font-semibold text-slate-800 dark:text-slate-100">
                    復習状況
                </span>
                <span className="tabular-nums text-slate-600 dark:text-slate-300">
                    期限到来 {dueCount}問
                </span>
            </div>
            {weakTags.length > 0 ? (
                <ul className="mt-3 space-y-1.5 text-sm text-slate-600 dark:text-slate-300">
                    {weakTags.map((row) => (
                        <li
                            key={row.tag}
                            className="flex items-center justify-between gap-3"
                        >
                            <span>{row.tag}</span>
                            <span className="tabular-nums text-xs text-slate-500 dark:text-slate-400">
                                正答率 {Math.round((row.accuracy ?? 0) * 100)}%
                            </span>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    まだ弱点データがありません。解くほど精度が上がります。
                </p>
            )}
        </div>
    );
}

function Lobby({
    genres,
    selectedGenreId,
    onSelectGenre,
    mode,
    onSelectMode,
    onStart,
    onResume,
    canResume,
    online,
    savedAt,
    summary,
    starting,
    defaultSetSize,
    onResetProgress,
    resetting,
    aiUnreadCount,
}) {
    const selected = genres.find((genre) => genre.id === selectedGenreId);

    return (
        <section className="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8">
            <h2 className="text-xl font-bold text-slate-900 dark:text-slate-50 sm:text-2xl">
                ジャンルを選ぶ
            </h2>
            <p className="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                期限到来と弱点タグを優先して、最大{defaultSetSize}
                問のセットを組み立てます。
            </p>

            <div className="mt-4">
                <StatusPill online={online} savedAt={savedAt} />
            </div>

            <div
                className="mt-5 grid grid-cols-1 gap-3"
                role="radiogroup"
                aria-label="ジャンル"
            >
                {genres.map((genre) => {
                    const isSelected = genre.id === selectedGenreId;
                    const stateClass = isSelected
                        ? 'border-indigo-500 bg-indigo-50 ring-2 ring-indigo-500/30 dark:border-indigo-400 dark:bg-indigo-950/40'
                        : 'border-slate-200 active:bg-slate-50 dark:border-slate-700 dark:active:bg-slate-800';

                    return (
                        <button
                            key={genre.id}
                            type="button"
                            role="radio"
                            aria-checked={isSelected}
                            onClick={() => onSelectGenre(genre.id)}
                            className={`min-h-16 rounded-2xl border px-4 py-4 text-left transition ${stateClass}`}
                        >
                            <div className="flex items-start justify-between gap-3">
                                <span className="text-base font-semibold text-slate-900 dark:text-slate-50">
                                    {genre.label}
                                </span>
                                <span className="shrink-0 rounded-md bg-slate-900 px-2.5 py-1 text-xs font-semibold tabular-nums text-white dark:bg-slate-100 dark:text-slate-900">
                                    {genre.size}問
                                </span>
                            </div>
                            <p className="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                                {genre.note}
                            </p>
                            {!genre.available && (
                                <p className="mt-2 text-xs font-medium text-amber-700 dark:text-amber-300">
                                    準備中
                                </p>
                            )}
                        </button>
                    );
                })}
            </div>

            <div className="mt-5">
                <WeaknessPanel summary={summary} />
            </div>

            <div className="mt-5 grid grid-cols-2 gap-2" role="radiogroup" aria-label="出題モード">
                {[
                    { id: 'balanced', label: '今日のセット', note: 'due + 新規' },
                    { id: 'weakness', label: '弱点集中', note: '弱いタグ優先' },
                ].map((item) => {
                    const isSelected = mode === item.id;
                    return (
                        <button
                            key={item.id}
                            type="button"
                            role="radio"
                            aria-checked={isSelected}
                            onClick={() => onSelectMode(item.id)}
                            className={`rounded-2xl border px-3 py-3 text-left transition ${
                                isSelected
                                    ? 'border-indigo-500 bg-indigo-50 dark:border-indigo-400 dark:bg-indigo-950/40'
                                    : 'border-slate-200 dark:border-slate-700'
                            }`}
                        >
                            <div className="text-sm font-semibold text-slate-900 dark:text-slate-50">
                                {item.label}
                            </div>
                            <div className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                {item.note}
                            </div>
                        </button>
                    );
                })}
            </div>

            <div className="mt-6 space-y-3">
                {canResume && (
                    <button
                        type="button"
                        onClick={onResume}
                        className="inline-flex min-h-12 w-full items-center justify-center rounded-2xl border border-indigo-300 bg-white px-4 py-3 text-sm font-semibold text-indigo-700 transition active:bg-indigo-50 dark:border-indigo-700 dark:bg-slate-950 dark:text-indigo-200"
                    >
                        続きから再開
                    </button>
                )}
                <button
                    type="button"
                    onClick={onStart}
                    disabled={!selected?.available || starting}
                    className="inline-flex min-h-12 w-full items-center justify-center rounded-2xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {starting
                        ? 'セット作成中…'
                        : selected?.available
                          ? 'セットを開始する'
                          : '問題準備中'}
                </button>
                <Link
                    href={route('learning.ai.index')}
                    className="inline-flex min-h-12 w-full items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-200"
                >
                    AI回答一覧
                    {aiUnreadCount > 0 ? `（未読 ${aiUnreadCount}）` : ''}
                </Link>
                <button
                    type="button"
                    onClick={onResetProgress}
                    disabled={resetting}
                    className="inline-flex min-h-12 w-full items-center justify-center rounded-2xl border border-rose-300 bg-white px-4 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50 dark:border-rose-700 dark:bg-slate-950 dark:text-rose-300"
                >
                    {resetting ? 'リセット中…' : '学習状況をリセット'}
                </button>
            </div>
        </section>
    );
}

function Quiz({
    question,
    index,
    total,
    selected,
    revealed,
    onSelect,
    onConfirm,
    onUnknown,
    onNext,
    onAskAi,
    askingAi,
    aiPrompt,
    onAiPromptChange,
    showAiForm,
    onToggleAiForm,
    aiMessage,
}) {
    const isLast = index + 1 >= total;
    const isUnknown = selected === 'unknown';
    const correct = !isUnknown && selected === question.answer;
    const progress = Math.round(((index + (revealed ? 1 : 0)) / total) * 100);
    const shuffledChoices = useMemo(
        () => shuffleChoices(question.choices),
        [question.id],
    );

    return (
        <section className="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div className="border-b border-slate-200 px-4 py-3 dark:border-slate-800">
                <div className="flex items-center justify-between gap-3 text-xs font-medium text-slate-500 dark:text-slate-400">
                    <span>
                        問 {index + 1} / {total}
                        {question.domain ? ` · ${question.domain}` : ''}
                    </span>
                    <span className="tabular-nums">{progress}%</span>
                </div>
                <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                    <div
                        className="h-full rounded-full bg-indigo-600 transition-all"
                        style={{ width: `${Math.max(progress, 6)}%` }}
                    />
                </div>
            </div>

            <div className="space-y-4 p-4 sm:p-8">
                <TagList tags={question.tags} />

                <h2 className="text-base font-semibold leading-relaxed text-slate-900 dark:text-slate-50 sm:text-xl">
                    {question.question}
                </h2>

                {question.code && (
                    <pre className="max-w-full overflow-x-auto rounded-xl bg-slate-950 p-3 text-[11px] leading-relaxed text-slate-100 sm:p-4 sm:text-xs">
                        <code>{question.code}</code>
                    </pre>
                )}

                <div className="space-y-3" role="radiogroup" aria-label="選択肢">
                    {shuffledChoices.map((choice, choiceIndex) => {
                        const isSelected = selected === choice.id;
                        const isAnswer = choice.id === question.answer;
                        let stateClass =
                            'border-slate-200 active:bg-slate-50 dark:border-slate-700 dark:active:bg-slate-800';

                        if (revealed && isAnswer) {
                            stateClass =
                                'border-emerald-500 bg-emerald-50 dark:border-emerald-400 dark:bg-emerald-950/40';
                        } else if (revealed && isSelected && !isAnswer) {
                            stateClass =
                                'border-rose-400 bg-rose-50 dark:border-rose-400 dark:bg-rose-950/40';
                        } else if (!revealed && isSelected) {
                            stateClass =
                                'border-indigo-500 bg-indigo-50 dark:border-indigo-400 dark:bg-indigo-950/40';
                        }

                        return (
                            <button
                                key={`${question.id}-${choice.id}`}
                                type="button"
                                role="radio"
                                aria-checked={isSelected}
                                disabled={revealed}
                                onClick={() => onSelect(choice.id)}
                                className={`flex min-h-14 w-full items-start gap-3 rounded-2xl border px-4 py-3.5 text-left transition disabled:cursor-default ${stateClass}`}
                            >
                                <span className="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white dark:bg-slate-100 dark:text-slate-900">
                                    {choiceLetter(String.fromCharCode(97 + choiceIndex))}
                                </span>
                                <span className="text-sm leading-relaxed text-slate-800 dark:text-slate-100 sm:text-[15px]">
                                    {choice.text}
                                </span>
                            </button>
                        );
                    })}
                </div>

                {revealed && (
                    <div
                        className={`rounded-2xl border px-4 py-3 text-sm leading-relaxed ${
                            correct
                                ? 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-100'
                                : 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-100'
                        }`}
                    >
                        <p className="font-semibold">
                            {correct ? '正解' : isUnknown ? 'わからない' : '不正解'}
                        </p>
                        <p className="mt-2 text-slate-700 dark:text-slate-200">
                            {question.explanation}
                        </p>
                        {!correct &&
                            !isUnknown &&
                            question.wrong_reasons?.[selected] && (
                                <p className="mt-2 text-slate-600 dark:text-slate-300">
                                    選択した答えについて:{' '}
                                    {question.wrong_reasons[selected]}
                                </p>
                            )}

                        <div className="mt-4 space-y-3">
                            <button
                                type="button"
                                onClick={onToggleAiForm}
                                className="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-indigo-300 bg-white px-3 py-2 text-sm font-semibold text-indigo-700 dark:border-indigo-700 dark:bg-slate-950 dark:text-indigo-200"
                            >
                                {showAiForm ? 'AI入力を閉じる' : 'AIに聞く'}
                            </button>

                            {showAiForm && (
                                <div className="space-y-2 rounded-xl border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-950">
                                    <textarea
                                        value={aiPrompt}
                                        onChange={(event) =>
                                            onAiPromptChange(event.target.value)
                                        }
                                        rows={4}
                                        placeholder="ここが分からない、もっと具体例が欲しい、など"
                                        className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                    />
                                    <button
                                        type="button"
                                        onClick={onAskAi}
                                        disabled={askingAi || !aiPrompt.trim()}
                                        className="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-indigo-600 px-3 py-2 text-sm font-semibold text-white disabled:opacity-50"
                                    >
                                        {askingAi ? '送信中…' : 'Geminiに聞く'}
                                    </button>
                                    {aiMessage && (
                                        <p className="text-xs text-slate-600 dark:text-slate-300">
                                            {aiMessage}
                                        </p>
                                    )}
                                </div>
                            )}
                        </div>
                    </div>
                )}
            </div>

            <div className="sticky bottom-0 space-y-2 border-t border-slate-200 bg-white/95 p-4 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95 pb-[max(1rem,env(safe-area-inset-bottom))]">
                {!revealed ? (
                    <>
                        <button
                            type="button"
                            onClick={onConfirm}
                            disabled={!selected}
                            className="inline-flex min-h-12 w-full items-center justify-center rounded-2xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            回答する
                        </button>
                        <button
                            type="button"
                            onClick={onUnknown}
                            className="inline-flex min-h-12 w-full items-center justify-center rounded-2xl border border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-700 dark:border-slate-600 dark:bg-slate-950 dark:text-slate-200"
                        >
                            わからない
                        </button>
                    </>
                ) : (
                    <button
                        type="button"
                        onClick={onNext}
                        className="inline-flex min-h-12 w-full items-center justify-center rounded-2xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700"
                    >
                        {isLast ? '結果を見る' : '次の問題へ'}
                    </button>
                )}
            </div>
        </section>
    );
}

function Result({
    answers,
    questions,
    genreLabel,
    modeLabel,
    breakdown,
    onRetry,
    online,
    syncState,
    pendingCount,
}) {
    const correctCount = answers.filter((item) => item.correct).length;
    const missTags = useMemo(() => {
        const counts = new Map();

        answers.forEach((item, answerIndex) => {
            if (item.correct) {
                return;
            }

            (questions[answerIndex]?.tags ?? []).forEach((tag) => {
                counts.set(tag, (counts.get(tag) ?? 0) + 1);
            });
        });

        return [...counts.entries()]
            .sort((a, b) => b[1] - a[1])
            .slice(0, 5);
    }, [answers, questions]);

    const syncMessage = {
        syncing: 'サーバへ同期中…（スケジュール更新含む）',
        synced: 'サーバへ同期済み。次回の出題間隔を更新しました。',
        queued: online
            ? `同期待ち（端末に保存済み${pendingCount ? `・未送信 ${pendingCount}件` : ''}）`
            : `オフラインのため同期待ち（通信回復後に自動送信${pendingCount ? `・${pendingCount}件` : ''}）`,
        error: '同期に失敗しました。通信回復後に再送します。',
    }[syncState];

    return (
        <section className="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8">
            <p className="text-xs font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-300">
                {genreLabel}
                {modeLabel ? ` · ${modeLabel}` : ''}
            </p>
            <h2 className="mt-2 text-2xl font-bold text-slate-900 dark:text-slate-50">
                結果
            </h2>
            <p className="mt-3 text-3xl font-bold tabular-nums text-indigo-600 dark:text-indigo-300">
                {correctCount} / {questions.length}
            </p>
            <p className="mt-2 text-sm text-slate-600 dark:text-slate-300">
                正答率{' '}
                {questions.length
                    ? Math.round((correctCount / questions.length) * 100)
                    : 0}
                %
            </p>

            {breakdown && (
                <p className="mt-3 text-xs text-slate-500 dark:text-slate-400">
                    内訳: due {breakdown.due ?? 0} / 弱点 {breakdown.weak ?? 0} /
                    新規 {breakdown.new ?? 0} / 補充 {breakdown.filler ?? 0}
                </p>
            )}

            {missTags.length > 0 && (
                <div className="mt-6">
                    <h3 className="text-sm font-semibold text-slate-800 dark:text-slate-100">
                        今回の弱点タグ
                    </h3>
                    <ul className="mt-2 space-y-1 text-sm text-slate-600 dark:text-slate-300">
                        {missTags.map(([tag, count]) => (
                            <li key={tag}>
                                {tag}（{count}）
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            <div
                className={`mt-6 rounded-xl border px-4 py-3 text-sm ${
                    syncState === 'synced'
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-950 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-100'
                        : 'border-amber-200 bg-amber-50 text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100'
                }`}
            >
                {syncMessage}
            </div>

            <button
                type="button"
                onClick={onRetry}
                className="mt-6 inline-flex min-h-12 w-full items-center justify-center rounded-2xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700"
            >
                ジャンル選択に戻る
            </button>
        </section>
    );
}

function pickPack(serverGenres, serverQuestionsByGenre) {
    const hasServerQuestions = Object.values(serverQuestionsByGenre || {}).some(
        (list) => Array.isArray(list) && list.length > 0,
    );

    if (hasServerQuestions) {
        return {
            genres: serverGenres,
            questionsByGenre: serverQuestionsByGenre,
            fromCache: false,
        };
    }

    const cached = loadQuestionPack();
    if (cached) {
        return {
            genres: cached.genres,
            questionsByGenre: cached.questionsByGenre,
            savedAt: cached.savedAt,
            fromCache: true,
        };
    }

    return {
        genres: serverGenres,
        questionsByGenre: serverQuestionsByGenre,
        fromCache: false,
    };
}

function localFallbackSet(questionsByGenre, genre, mode, size) {
    const pool = [...(questionsByGenre[genre] ?? [])];
    const sliced = pool.slice(0, size);
    return {
        mode,
        genre,
        size: sliced.length,
        questions: sliced,
        breakdown: {
            due: 0,
            weak: 0,
            new: sliced.length,
            filler: 0,
        },
        weak_tags: [],
        due_count: 0,
        offline_fallback: true,
    };
}

export default function Index({
    genres: serverGenres,
    questionsByGenre: serverQuestionsByGenre,
    summaries: serverSummaries = {},
    defaultSetSize = 10,
    aiUnreadCount: initialAiUnreadCount = 0,
}) {
    const online = useOnline();
    const initialPack = useMemo(
        () => pickPack(serverGenres, serverQuestionsByGenre),
        [serverGenres, serverQuestionsByGenre],
    );

    const [genres] = useState(initialPack.genres);
    const [questionsByGenre] = useState(initialPack.questionsByGenre);
    const [savedAt, setSavedAt] = useState(initialPack.savedAt ?? null);
    const [summaries, setSummaries] = useState(serverSummaries);
    const [sessionAvailable, setSessionAvailable] = useState(false);
    const [clientUuid, setClientUuid] = useState(null);
    const [startedAt, setStartedAt] = useState(null);
    const [syncState, setSyncState] = useState('queued');
    const [pendingCount, setPendingCount] = useState(0);
    const [mode, setMode] = useState('balanced');
    const [starting, setStarting] = useState(false);
    const [activeMode, setActiveMode] = useState('balanced');
    const [breakdown, setBreakdown] = useState(null);
    const [resetting, setResetting] = useState(false);
    const [aiUnreadCount, setAiUnreadCount] = useState(initialAiUnreadCount);
    const [showAiForm, setShowAiForm] = useState(false);
    const [aiPrompt, setAiPrompt] = useState('');
    const [askingAi, setAskingAi] = useState(false);
    const [aiMessage, setAiMessage] = useState('');
    const syncedClientUuidRef = useRef(null);

    const defaultGenreId =
        genres.find((genre) => genre.id === 'laravel' && genre.available)?.id ??
        genres.find((genre) => genre.available)?.id ??
        genres[0]?.id ??
        null;

    const [phase, setPhase] = useState(PHASE.lobby);
    const [selectedGenreId, setSelectedGenreId] = useState(defaultGenreId);
    const [activeQuestions, setActiveQuestions] = useState([]);
    const [index, setIndex] = useState(0);
    const [selected, setSelected] = useState(null);
    const [revealed, setRevealed] = useState(false);
    const [answers, setAnswers] = useState([]);

    const selectedGenre = genres.find((genre) => genre.id === selectedGenreId);
    const question = activeQuestions[index];
    const selectedSummary = summaries?.[selectedGenreId] ?? {
        due_count: 0,
        weak_tags: [],
    };

    useEffect(() => {
        registerLearningServiceWorker();
        warmLearningOfflineCache();
        flushAttemptSyncQueue().then(() => {
            setPendingCount(pendingSyncCount());
        });

        const hasServerQuestions = Object.values(
            serverQuestionsByGenre || {},
        ).some((list) => Array.isArray(list) && list.length > 0);
        if (hasServerQuestions) {
            const nextSavedAt = saveQuestionPack(
                serverGenres,
                serverQuestionsByGenre,
            );
            if (nextSavedAt) {
                setSavedAt(nextSavedAt);
            }
        }

        const session = loadSession();
        setSessionAvailable(
            Boolean(
                session &&
                    session.phase &&
                    session.phase !== PHASE.lobby &&
                    Array.isArray(session.activeQuestions) &&
                    session.activeQuestions.length > 0,
            ),
        );
    }, [serverGenres, serverQuestionsByGenre]);

    useEffect(() => {
        if (phase === PHASE.lobby) {
            return;
        }

        saveSession({
            phase,
            selectedGenreId,
            activeQuestions,
            index,
            selected,
            revealed,
            answers,
            clientUuid,
            startedAt,
            mode: activeMode,
            breakdown,
        });
    }, [
        phase,
        selectedGenreId,
        activeQuestions,
        index,
        selected,
        revealed,
        answers,
        clientUuid,
        startedAt,
        activeMode,
        breakdown,
    ]);

    useEffect(() => {
        if (phase !== PHASE.result || !clientUuid || !answers.length) {
            return;
        }
        if (syncedClientUuidRef.current === clientUuid) {
            return;
        }
        syncedClientUuidRef.current = clientUuid;

        const payload = {
            client_uuid: clientUuid,
            genre: selectedGenreId,
            mode: activeMode,
            started_at: startedAt,
            finished_at: new Date().toISOString(),
            answers: answers.map((item, answerIndex) => ({
                question_id: item.questionId,
                choice_id: item.choiceId,
                is_correct: item.correct,
                tags: activeQuestions[answerIndex]?.tags ?? [],
                answered_at: item.answeredAt ?? null,
            })),
        };

        enqueueAttemptSync(payload);
        setPendingCount(pendingSyncCount());
        setSyncState('syncing');

        flushAttemptSyncQueue()
            .then((result) => {
                setPendingCount(result.remaining);
                setSyncState(result.remaining === 0 ? 'synced' : 'queued');
            })
            .catch(() => {
                setPendingCount(pendingSyncCount());
                setSyncState('error');
            });
    }, [
        phase,
        clientUuid,
        answers,
        selectedGenreId,
        startedAt,
        activeQuestions,
        activeMode,
    ]);

    const beginWithSet = (set) => {
        const nextQuestions = set.questions ?? [];
        if (!nextQuestions.length) {
            return;
        }

        saveTodaySet(set);
        setActiveQuestions(nextQuestions);
        setBreakdown(set.breakdown ?? null);
        setActiveMode(set.mode ?? mode);
        setPhase(PHASE.quiz);
        setIndex(0);
        setSelected(null);
        setRevealed(false);
        setAnswers([]);
        setClientUuid(createClientUuid());
        setStartedAt(new Date().toISOString());
        setSyncState('queued');
        setSessionAvailable(true);
        if (set.weak_tags || typeof set.due_count === 'number') {
            setSummaries((prev) => ({
                ...prev,
                [set.genre]: {
                    due_count: set.due_count ?? prev?.[set.genre]?.due_count ?? 0,
                    weak_tags: set.weak_tags ?? prev?.[set.genre]?.weak_tags ?? [],
                },
            }));
        }
    };

    const resetQuiz = () => {
        clearSession();
        setSessionAvailable(false);
        setPhase(PHASE.lobby);
        setActiveQuestions([]);
        setIndex(0);
        setSelected(null);
        setRevealed(false);
        setAnswers([]);
        setClientUuid(null);
        setStartedAt(null);
        setSyncState('queued');
        setBreakdown(null);
        syncedClientUuidRef.current = null;
    };

    const startQuiz = async () => {
        if (!selectedGenreId || !selectedGenre?.available || starting) {
            return;
        }

        setStarting(true);
        try {
            if (online) {
                const response = await window.axios.post(
                    route('learning.sets.build'),
                    {
                        genre: selectedGenreId,
                        mode,
                        size: defaultSetSize,
                    },
                );
                beginWithSet(response.data);
                return;
            }

            const cached = loadTodaySet(selectedGenreId, mode);
            if (cached?.questions?.length) {
                beginWithSet(cached);
                return;
            }

            beginWithSet(
                localFallbackSet(
                    questionsByGenre,
                    selectedGenreId,
                    mode,
                    defaultSetSize,
                ),
            );
        } catch (error) {
            const cached = loadTodaySet(selectedGenreId, mode);
            if (cached?.questions?.length) {
                beginWithSet(cached);
                return;
            }
            beginWithSet(
                localFallbackSet(
                    questionsByGenre,
                    selectedGenreId,
                    mode,
                    defaultSetSize,
                ),
            );
        } finally {
            setStarting(false);
        }
    };

    const resumeQuiz = () => {
        const session = loadSession();
        if (!session?.activeQuestions?.length) {
            setSessionAvailable(false);
            return;
        }

        setSelectedGenreId(session.selectedGenreId ?? defaultGenreId);
        setActiveQuestions(session.activeQuestions);
        setIndex(session.index ?? 0);
        setSelected(session.selected ?? null);
        setRevealed(Boolean(session.revealed));
        setAnswers(session.answers ?? []);
        setClientUuid(session.clientUuid ?? createClientUuid());
        setStartedAt(session.startedAt ?? new Date().toISOString());
        setActiveMode(session.mode ?? 'balanced');
        setBreakdown(session.breakdown ?? null);
        setPhase(session.phase === PHASE.result ? PHASE.result : PHASE.quiz);
    };

    const confirmAnswer = () => {
        if (!selected || !question) {
            return;
        }

        setAnswers((prev) => [
            ...prev,
            {
                questionId: question.id,
                choiceId: selected,
                correct: selected === question.answer,
                answeredAt: new Date().toISOString(),
            },
        ]);
        setRevealed(true);
        setShowAiForm(false);
        setAiPrompt('');
        setAiMessage('');
    };

    const markUnknown = () => {
        if (!question || revealed) {
            return;
        }

        setSelected('unknown');
        setAnswers((prev) => [
            ...prev,
            {
                questionId: question.id,
                choiceId: 'unknown',
                correct: false,
                answeredAt: new Date().toISOString(),
            },
        ]);
        setRevealed(true);
        setShowAiForm(false);
        setAiPrompt('');
        setAiMessage('');
    };

    const goNext = () => {
        if (index + 1 >= activeQuestions.length) {
            setPhase(PHASE.result);
            return;
        }

        setIndex((prev) => prev + 1);
        setSelected(null);
        setRevealed(false);
        setShowAiForm(false);
        setAiPrompt('');
        setAiMessage('');
    };

    const resetProgress = async () => {
        if (resetting) {
            return;
        }
        if (
            !window.confirm(
                '学習状況（正誤・スケジュール・AI回答）をすべてリセットしますか？',
            )
        ) {
            return;
        }

        setResetting(true);
        try {
            await window.axios.post(route('learning.reset'));
            clearLocalLearningData();
            clearSession();
            setSummaries({
                laravel: { due_count: 0, weak_tags: [] },
                react: { due_count: 0, weak_tags: [] },
                aws: { due_count: 0, weak_tags: [] },
                all: { due_count: 0, weak_tags: [] },
            });
            setSessionAvailable(false);
            setAiUnreadCount(0);
            setPhase(PHASE.lobby);
            setActiveQuestions([]);
            setAnswers([]);
            setPendingCount(0);
            syncedClientUuidRef.current = null;
            router.reload({ only: ['summaries', 'aiUnreadCount'] });
        } catch (error) {
            window.alert('リセットに失敗しました。通信状況を確認してください。');
        } finally {
            setResetting(false);
        }
    };

    const askAi = async () => {
        if (!question || askingAi || !aiPrompt.trim()) {
            return;
        }

        setAskingAi(true);
        setAiMessage('');
        try {
            const response = await window.axios.post(route('learning.ai.ask'), {
                question_id: question.id,
                domain: question.domain ?? null,
                question_text: question.question,
                code: question.code ?? null,
                explanation: question.explanation ?? null,
                user_prompt: aiPrompt.trim(),
            });

            if (response.data?.ok) {
                setAiMessage('AI回答を保存しました。一覧から確認できます。');
                setAiUnreadCount((prev) => prev + 1);
                setShowAiForm(false);
                setAiPrompt('');
            } else {
                setAiMessage(
                    response.data?.item?.error_message ||
                        'AI回答の生成に失敗しました。',
                );
            }
        } catch (error) {
            setAiMessage('AIへの送信に失敗しました。通信状況を確認してください。');
        } finally {
            setAskingAi(false);
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title="学習">
                <meta
                    name="viewport"
                    content="width=device-width, initial-scale=1, viewport-fit=cover"
                />
            </Head>

            <div className="pb-[max(1.5rem,env(safe-area-inset-bottom))] pt-4 sm:py-8">
                <div className="mx-auto flex max-w-xl flex-col gap-4 px-3 sm:max-w-3xl sm:px-6 lg:px-8">
                    <div className="flex items-center justify-between gap-3 px-1">
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-300">
                                Learning
                            </p>
                            <h1 className="text-lg font-bold text-slate-900 dark:text-slate-50">
                                学習
                            </h1>
                        </div>
                        <div className="flex items-center gap-2">
                            <Link
                                href={route('learning.ai.index')}
                                className="inline-flex min-h-10 items-center rounded-xl border border-slate-200 px-3 text-sm font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200"
                            >
                                AI
                                {aiUnreadCount > 0 ? ` ${aiUnreadCount}` : ''}
                            </Link>
                            <Link
                                href={route('tasks.index')}
                                className="inline-flex min-h-10 items-center rounded-xl border border-slate-200 px-3 text-sm font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200"
                            >
                                タスクへ
                            </Link>
                        </div>
                    </div>

                    {phase === PHASE.lobby && (
                        <Lobby
                            genres={genres}
                            selectedGenreId={selectedGenreId}
                            onSelectGenre={setSelectedGenreId}
                            mode={mode}
                            onSelectMode={setMode}
                            onStart={startQuiz}
                            onResume={resumeQuiz}
                            canResume={sessionAvailable}
                            online={online}
                            savedAt={savedAt}
                            summary={selectedSummary}
                            starting={starting}
                            defaultSetSize={defaultSetSize}
                            onResetProgress={resetProgress}
                            resetting={resetting}
                            aiUnreadCount={aiUnreadCount}
                        />
                    )}

                    {phase === PHASE.quiz && question && (
                        <Quiz
                            question={question}
                            index={index}
                            total={activeQuestions.length}
                            selected={selected}
                            revealed={revealed}
                            onSelect={setSelected}
                            onConfirm={confirmAnswer}
                            onUnknown={markUnknown}
                            onNext={goNext}
                            onAskAi={askAi}
                            askingAi={askingAi}
                            aiPrompt={aiPrompt}
                            onAiPromptChange={setAiPrompt}
                            showAiForm={showAiForm}
                            onToggleAiForm={() => setShowAiForm((prev) => !prev)}
                            aiMessage={aiMessage}
                        />
                    )}

                    {phase === PHASE.result && (
                        <Result
                            answers={answers}
                            questions={activeQuestions}
                            genreLabel={selectedGenre?.label ?? ''}
                            modeLabel={
                                activeMode === 'weakness'
                                    ? '弱点集中'
                                    : '今日のセット'
                            }
                            breakdown={breakdown}
                            onRetry={resetQuiz}
                            online={online}
                            syncState={syncState}
                            pendingCount={pendingCount}
                        />
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
