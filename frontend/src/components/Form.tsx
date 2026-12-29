import { useMutation } from "@tanstack/react-query";
import { useEffect, useRef, type FormEvent, type ReactNode } from "react";
import { ApiError } from "../lib/api";
import { useText } from "../text/locale";

type Props = {
  onSubmit: (values: Record<string, FormDataEntryValue>) => Promise<void>;
  submitLabel: string;
  /** Shown after saving, for a form that stays on the page */
  savedMessage?: string;
  /** Empties the form after saving, to add the next thing */
  isEmptiedAfterwards?: boolean;
  /** For something that can't be undone */
  isDangerous?: boolean;
  /** Gets the wrong fields that the API reported */
  children: (errors: Partial<Record<string, string[]>>) => ReactNode;
};

export function Form({
  onSubmit,
  submitLabel,
  savedMessage,
  isEmptiedAfterwards = false,
  isDangerous = false,
  children,
}: Props) {
  const text = useText();
  const form = useRef<HTMLFormElement>(null);
  const { mutate, isPending, isSuccess, error } = useMutation({
    mutationFn: onSubmit,
    onSuccess: () => {
      if (isEmptiedAfterwards) form.current?.reset();
      // Passwords must not stay in a form that has been saved
      form.current
        ?.querySelectorAll<HTMLInputElement>("[type=password]")
        .forEach((field) => (field.value = ""));
    },
  });

  const errors = error instanceof ApiError ? error.errors : {};
  const hasWrongField = Object.keys(errors).length > 0;

  // Takes people who use a keyboard or a screen reader to the first problem
  useEffect(() => {
    if (error)
      form.current?.querySelector<HTMLElement>("[aria-invalid=true]")?.focus();
  }, [error]);

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!isPending)
      mutate(Object.fromEntries(new FormData(event.currentTarget)));
  }

  return (
    // noValidate, so that all messages come from the API and look the same
    <form ref={form} onSubmit={submit} noValidate className="space-y-5">
      {error && !hasWrongField && (
        <p
          role="alert"
          className="rounded-lg border border-red-700 bg-red-50 p-3 text-red-800"
        >
          {error instanceof ApiError
            ? error.message
            : text.noConnection}
        </p>
      )}

      {children(errors)}

      <div>
        <button
          type="submit"
          aria-disabled={isPending}
          className={`w-full ${isDangerous ? "button-danger" : "button-main"}`}
        >
          {isPending ? text.pleaseWait : submitLabel}
        </button>

        {/* Always there, because screen readers only notice when its text changes */}
        {savedMessage && (
          <p role="status" className="not-empty:mt-3">
            {isSuccess && savedMessage}
          </p>
        )}
      </div>
    </form>
  );
}
