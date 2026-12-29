import { useMutation } from '@tanstack/react-query'
import { useState } from 'react'
import { useText } from '../text/locale'
import { ErrorNote } from './ErrorNote'

type Props = {
  label: string
  /** Read out instead of the label, when the same button is there several times */
  fullLabel?: string
  question: string
  yes: string
  onConfirm: () => Promise<void>
  /** Looks like the most important button of the page */
  isMain?: boolean
}

/** For things that can't be undone. Asks once more, right where the button was. */
export function ConfirmButton({ label, fullLabel, question, yes, onConfirm, isMain = false }: Props) {
  const text = useText()
  const [isAsking, setIsAsking] = useState(false)
  const { mutate, isPending, error, reset } = useMutation({ mutationFn: onConfirm, onSettled: () => setIsAsking(false) })

  if (!isAsking) {
    return (
      <div>
        <button
          type="button"
          aria-label={fullLabel}
          onClick={() => {
            reset()
            setIsAsking(true)
          }}
          className={isMain ? 'button-main' : 'py-2.5 text-stone-700 underline'}
        >
          {label}
        </button>
        {error && <ErrorNote error={error} />}
      </div>
    )
  }

  return (
    <div role="group" aria-label={question} className="flex flex-wrap items-center gap-x-5 py-2.5">
      <p>{question}</p>
      <button
        type="button"
        aria-disabled={isPending}
        onClick={() => !isPending && mutate()}
        className="font-semibold text-red-800 underline aria-disabled:opacity-60"
      >
        {isPending ? text.pleaseWait : yes}
      </button>
      {/* The keyboard starts at the safe answer */}
      <button type="button" autoFocus onClick={() => !isPending && setIsAsking(false)} className="underline">
        {text.no}
      </button>
    </div>
  )
}
