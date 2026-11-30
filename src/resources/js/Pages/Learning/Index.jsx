import AppSectionTabs from '@/Components/AppSectionTabs';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';

const PHASE = {
    lobby: 'lobby',
    quiz: 'quiz',
    result: 'result',
};

function choiceLetter(id) {
    return String(id || '').toUpperCase();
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
                    className="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                >
                    {tag}
                </span>
            ))}
        </div>
    );
}

function Lobby({ genres, selectedGenreId, onSelectGenre, onStart }) {
    const selected = genres.find((genre) => genre.id === selectedGenreId);

    return (
        <section className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8">
            <h2 className="text-2xl font-bold text-slate-900 dark:text-slate-50">
                ジャンルを選ぶ
            </h2>
            <p className="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                問題を始める前に、出題範囲を選択してください。
            </p>

            <div
                className="mt-6 grid gap-3 sm:grid-cols-2"
                role="radiogroup"
                aria-label="ジャンル"
            >
                {genres.map((genre) => {
                    const isSelected = genre.id === selectedGenreId;
                    const stateClass = isSelected
                        ? 'border-indigo-500 bg-indigo-50 ring-2 ring-indigo-500/30 dark:border-indigo-400 dark:bg-indigo-950/40'
                        : 'border-slate-200 hover:border-indigo-300 dark:border-slate-700 dark:hover:border-indigo-500';

                    return (
                        <button
                            key={genre.id}
                            type="button"
                            role="radio"
                            aria-checked={isSelected}
                            onClick={() => onSelectGenre(genre.id)}
                            className={`rounded-xl border px-4 py-4 text-left transition ${stateClass}`}
                        >
                            <div className="flex items-start justify-between gap-3">
                                <span className="text-base font-semibold text-slate-900 dark:text-slate-50">
                                    {genre.label}
                                </span>
                                <span className="shrink-0 rounded-md bg-slate-900 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-white dark:bg-slate-100 dark:text-slate-900">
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

            <dl className="mt-6 grid grid-cols-2 gap-3 text-sm">
                <div className="rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-700">
                    <dt className="text-xs text-slate-500 dark:text-slate-400">
                        選択中
                    </dt>
                    <dd className="mt-1 text-lg font-semibold text-slate-900 dark:text-slate-100">
                        {selected?.label ?? '未選択'}
                    </dd>
                </div>
                <div className="rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-700">
                    <dt className="text-xs text-slate-500 dark:text-slate-400">
                        形式
                    </dt>
                    <dd className="mt-1 text-lg font-semibold text-slate-900 dark:text-slate-100">
                        4択
                    </dd>
                </div>
            </dl>

            <button
                type="button"
                onClick={onStart}
                disabled={!selected?.available}
                className="mt-8 inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus:ring-offset-slate-900 sm:w-auto"
            >
                {selected?.available ? 'セットを開始する' : '問題準備中'}
            </button>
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
    onNext,
}) {
    const isLast = index + 1 >= total;
    const correct = selected === question.answer;

    return (
        <section className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-xs font-medium text-slate-500 dark:text-slate-400">
                    問 {index + 1} / {total}
                    {question.domain ? ` · ${question.domain}` : ''}
                </p>
                <TagList tags={question.tags} />
            </div>

            <h2 className="mt-4 text-lg font-semibold leading-relaxed text-slate-900 dark:text-slate-50 sm:text-xl">
                {question.question}
            </h2>

            {question.code && (
                <pre className="mt-4 overflow-x-auto rounded-xl bg-slate-950 p-4 text-xs leading-relaxed text-slate-100">
                    <code>{question.code}</code>
                </pre>
            )}

            <div className="mt-6 space-y-3" role="radiogroup" aria-label="選択肢">
                {question.choices.map((choice) => {
                    const isSelected = selected === choice.id;
                    const isAnswer = choice.id === question.answer;
                    let stateClass =
                        'border-slate-200 hover:border-indigo-300 dark:border-slate-700 dark:hover:border-indigo-500';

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
                            key={choice.id}
                            type="button"
                            role="radio"
                            aria-checked={isSelected}
                            disabled={revealed}
                            onClick={() => onSelect(choice.id)}
                            className={`flex w-full items-start gap-3 rounded-xl border px-4 py-3 text-left transition disabled:cursor-default ${stateClass}`}
                        >
                            <span className="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white dark:bg-slate-100 dark:text-slate-900">
                                {choiceLetter(choice.id)}
                            </span>
                            <span className="text-sm leading-relaxed text-slate-800 dark:text-slate-100">
                                {choice.text}
                            </span>
                        </button>
                    );
                })}
            </div>

            {revealed && (
                <div
                    className={`mt-6 rounded-xl border px-4 py-3 text-sm leading-relaxed ${
                        correct
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-100'
                            : 'border-rose-200 bg-rose-50 text-rose-900 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-100'
                    }`}
                >
                    <p className="font-semibold">
                        {correct ? '正解' : '不正解'}
                    </p>
                    <p className="mt-2 text-slate-700 dark:text-slate-200">
                        {question.explanation}
                    </p>
                    {!correct && question.wrong_reasons?.[selected] && (
                        <p className="mt-2 text-slate-600 dark:text-slate-300">
                            選択した答えについて: {question.wrong_reasons[selected]}
                        </p>
                    )}
                </div>
            )}

            <div className="mt-8 flex flex-wrap gap-3">
                {!revealed ? (
                    <button
                        type="button"
                        onClick={onConfirm}
                        disabled={!selected}
                        className="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        回答する
                    </button>
                ) : (
                    <button
                        type="button"
                        onClick={onNext}
                        className="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                    >
                        {isLast ? '結果を見る' : '次の問題へ'}
                    </button>
                )}
            </div>
        </section>
    );
}

function Result({ answers, questions, genreLabel, onRetry }) {
    const correctCount = answers.filter((item) => item.correct).length;
    const missTags = useMemo(() => {
        const counts = new Map();

        answers.forEach((item, index) => {
            if (item.correct) {
                return;
            }

            (questions[index]?.tags ?? []).forEach((tag) => {
                counts.set(tag, (counts.get(tag) ?? 0) + 1);
            });
        });

        return [...counts.entries()]
            .sort((a, b) => b[1] - a[1])
            .slice(0, 5);
    }, [answers, questions]);

    return (
        <section className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8">
            <p className="text-xs font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-300">
                {genreLabel}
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

            {missTags.length > 0 && (
                <div className="mt-6">
                    <h3 className="text-sm font-semibold text-slate-800 dark:text-slate-100">
                        今回の弱点タグ（仮）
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

            <div className="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100">
                回答ログのサーバ保存、弱点に基づく再出題、エビングハウス曲線による間隔反復は次フェーズで実装します。
            </div>

            <button
                type="button"
                onClick={onRetry}
                className="mt-8 inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
            >
                ジャンル選択に戻る
            </button>
        </section>
    );
}

export default function Index({ genres, questionsByGenre }) {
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

    const resetQuiz = () => {
        setPhase(PHASE.lobby);
        setActiveQuestions([]);
        setIndex(0);
        setSelected(null);
        setRevealed(false);
        setAnswers([]);
    };

    const startQuiz = () => {
        if (!selectedGenreId || !selectedGenre?.available) {
            return;
        }

        const nextQuestions = questionsByGenre[selectedGenreId] ?? [];
        if (!nextQuestions.length) {
            return;
        }

        setActiveQuestions(nextQuestions);
        setPhase(PHASE.quiz);
        setIndex(0);
        setSelected(null);
        setRevealed(false);
        setAnswers([]);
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
            },
        ]);
        setRevealed(true);
    };

    const goNext = () => {
        if (index + 1 >= activeQuestions.length) {
            setPhase(PHASE.result);
            return;
        }

        setIndex((prev) => prev + 1);
        setSelected(null);
        setRevealed(false);
    };

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-slate-800 dark:text-slate-100">
                    学習
                </h2>
            }
        >
            <Head title="学習" />

            <div className="py-6 sm:py-8">
                <div className="mx-auto flex max-w-3xl flex-col gap-4 px-4 sm:px-6 lg:px-8">
                    <AppSectionTabs activeTab="learning" />

                    {phase === PHASE.lobby && (
                        <Lobby
                            genres={genres}
                            selectedGenreId={selectedGenreId}
                            onSelectGenre={setSelectedGenreId}
                            onStart={startQuiz}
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
                            onNext={goNext}
                        />
                    )}

                    {phase === PHASE.result && (
                        <Result
                            answers={answers}
                            questions={activeQuestions}
                            genreLabel={selectedGenre?.label ?? ''}
                            onRetry={resetQuiz}
                        />
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
