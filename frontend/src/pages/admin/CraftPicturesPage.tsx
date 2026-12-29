import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { asForm } from '../../admin/asForm'
import { PictureField } from '../../admin/PictureField'
import type { AdminPicture } from '../../admin/types'
import { useCraft } from '../../admin/useCraft'
import { ConfirmButton } from '../../components/ConfirmButton'
import { ErrorNote } from '../../components/ErrorNote'
import { Form } from '../../components/Form'
import { TextField } from '../../components/TextField'
import { api } from '../../lib/api'
import { useLocale, useText } from '../../text/locale'

export function CraftPicturesPage() {
  const text = useText()
  const craft = useCraft()
  const queryClient = useQueryClient()

  const move = useMutation({
    mutationFn: async ({ id, position }: { id: number; position: number }) => {
      await api(`/admin/images/${id}`, { method: 'PATCH', body: { position } })
      await queryClient.invalidateQueries()
    },
  })

  async function add(values: Record<string, FormDataEntryValue>) {
    await api(`/admin/products/${craft.id}/images`, { method: 'POST', body: asForm(values) })
    await queryClient.invalidateQueries()
  }

  return (
    <>
      {craft.images.length === 0 && <p>{text.noPictures}</p>}
      {move.error && <ErrorNote error={move.error} />}
      <ol className="space-y-4">
        {craft.images.map((picture, index) => (
          <PictureRow
            key={picture.id}
            picture={picture}
            // Counted here, because a deleted picture leaves a gap in the positions
            number={index + 1}
            isLast={index === craft.images.length - 1}
            onMove={(position) => !move.isPending && move.mutate({ id: picture.id, position })}
          />
        ))}
      </ol>

      <section className="mt-8 rounded-lg border border-stone-200 bg-white p-5">
        <h2 className="mb-4 text-xl font-bold">{text.addPicture}</h2>
        <Form onSubmit={add} submitLabel={text.addPicture} savedMessage={text.pictureAdded} isEmptiedAfterwards>
          {(errors) => (
            <>
              <PictureField errors={errors.image} />
              <AltFields errors={errors} />
            </>
          )}
        </Form>
      </section>
    </>
  )
}

type RowProps = {
  picture: AdminPicture
  number: number
  isLast: boolean
  onMove: (position: number) => void
}

function PictureRow({ picture, number, isLast, onMove }: RowProps) {
  const text = useText()
  const locale = useLocale()
  const queryClient = useQueryClient()
  const [isOpen, setIsOpen] = useState(false)
  const name = text.pictureNumber(number)

  async function save(values: Record<string, FormDataEntryValue>) {
    await api(`/admin/images/${picture.id}`, { method: 'PATCH', body: values })
    await queryClient.invalidateQueries()
    setIsOpen(false)
  }

  async function remove() {
    await api(`/admin/images/${picture.id}`, { method: 'DELETE' })
    await queryClient.invalidateQueries()
  }

  return (
    <li className="rounded-lg border border-stone-200 bg-white p-4">
      <div className="flex gap-4">
        <img
          src={picture.small_url}
          alt={locale === 'ja' ? picture.alt_ja : picture.alt_en}
          className="size-24 shrink-0 rounded-lg bg-stone-200 object-cover sm:size-32"
        />
        <div className="min-w-0">
          <p className="font-semibold">{number === 1 ? text.mainPicture : name}</p>
          {!isOpen && (
            <>
              <p lang="en">{picture.alt_en}</p>
              <p lang="ja">{picture.alt_ja}</p>
            </>
          )}
        </div>
      </div>

      {isOpen ? (
        <div className="mt-4">
          <Form onSubmit={save} submitLabel={text.save}>
            {(errors) => <AltFields picture={picture} errors={errors} />}
          </Form>
          <button type="button" onClick={() => setIsOpen(false)} className="mt-3 w-full py-2.5 underline">
            {text.doNotSave}
          </button>
        </div>
      ) : (
        <div className="mt-2 flex flex-wrap gap-x-6">
          {/* Not removed at the ends of the list, or the keyboard would lose its place */}
          <MoveButton label={text.moveEarlier} name={name} isOff={number === 1} onClick={() => onMove(number - 1)} />
          <MoveButton label={text.moveLater} name={name} isOff={isLast} onClick={() => onMove(number + 1)} />
          <button
            type="button"
            aria-label={`${text.change}: ${name}`}
            onClick={() => setIsOpen(true)}
            className="py-2.5 text-stone-700 underline"
          >
            {text.change}
          </button>
          <ConfirmButton
            label={text.remove}
            fullLabel={`${text.remove}: ${name}`}
            question={text.reallyDeletePicture}
            yes={text.yesDelete}
            onConfirm={remove}
          />
        </div>
      )}
    </li>
  )
}

function MoveButton({ label, name, isOff, onClick }: { label: string; name: string; isOff: boolean; onClick: () => void }) {
  return (
    <button
      type="button"
      aria-label={`${label}: ${name}`}
      aria-disabled={isOff}
      onClick={() => !isOff && onClick()}
      className="py-2.5 text-stone-700 underline aria-disabled:cursor-default aria-disabled:no-underline aria-disabled:opacity-50"
    >
      {label}
    </button>
  )
}

function AltFields({ picture, errors }: { picture?: AdminPicture; errors: Partial<Record<string, string[]>> }) {
  const text = useText()

  return (
    <>
      <TextField
        label={text.altEn}
        name="alt_en"
        lang="en"
        defaultValue={picture?.alt_en}
        hint={text.altHint}
        errors={errors.alt_en}
      />
      <TextField
        label={text.altJa}
        name="alt_ja"
        lang="ja"
        defaultValue={picture?.alt_ja}
        hint={text.altHint}
        errors={errors.alt_ja}
      />
    </>
  )
}
