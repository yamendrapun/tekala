import { useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useLocation } from 'react-router'
import { ConfirmButton } from '../components/ConfirmButton'
import { Form } from '../components/Form'
import { TextAreaField } from '../components/TextAreaField'
import { api } from '../lib/api'
import type { ProductDetail } from '../products/types'
import { useText } from '../text/locale'
import { ReviewText } from './ReviewText'
import { StarsField } from './StarsField'

const LONGEST_COMMENT = 1000

/** What this customer can do: log in, write a review, or change the one they wrote. */
export function MyReview({ product }: { product: ProductDetail }) {
  const text = useText()
  const { pathname } = useLocation()
  const queryClient = useQueryClient()
  const [isOpen, setIsOpen] = useState(false)
  const review = product.my_review

  if (product.can_review === null) {
    return (
      <p>
        {text.boughtThis}{' '}
        <Link to="/login" state={{ from: pathname }} className="font-medium underline">
          {text.logInToReview}
        </Link>
      </p>
    )
  }

  if (!product.can_review && !review) return <p className="text-stone-700">{text.onlyBuyersReview}</p>

  // The average stars are also on the cards of the shop, so everything is asked again
  const refresh = () => queryClient.invalidateQueries()

  async function save(values: Record<string, FormDataEntryValue>) {
    await (review
      ? api(`/reviews/${review.id}`, { method: 'PATCH', body: values })
      : api(`/products/${product.slug}/reviews`, { method: 'POST', body: values }))
    await refresh()
    setIsOpen(false)
  }

  async function remove(id: number) {
    await api(`/reviews/${id}`, { method: 'DELETE' })
    await refresh()
  }

  if (isOpen) {
    return (
      <section className="rounded-lg border border-stone-200 bg-white p-5">
        <h3 className="mb-4 text-xl font-bold">{text.yourReview}</h3>
        <Form onSubmit={save} submitLabel={text.saveReview}>
          {(errors) => (
            <>
              <StarsField defaultValue={review?.rating} errors={errors.rating} />
              <TextAreaField
                label={text.comment}
                name="comment"
                rows={4}
                maxLength={LONGEST_COMMENT}
                defaultValue={review?.comment ?? ''}
                hint={text.commentHint}
                errors={errors.comment}
              />
            </>
          )}
        </Form>
        <button type="button" onClick={() => setIsOpen(false)} className="mt-3 w-full py-2.5 underline">
          {text.doNotSave}
        </button>
      </section>
    )
  }

  if (!review) {
    return (
      <button type="button" onClick={() => setIsOpen(true)} className="button-main">
        {text.writeReview}
      </button>
    )
  }

  return (
    <section className="rounded-lg border border-stone-200 bg-white p-5">
      <h3 className="mb-2 text-xl font-bold">{text.yourReview}</h3>
      <ReviewText review={review} />
      <div className="mt-2 flex flex-wrap gap-x-6">
        <button type="button" onClick={() => setIsOpen(true)} className="py-2.5 text-stone-700 underline">
          {text.change}
        </button>
        <ConfirmButton
          label={text.remove}
          question={text.reallyDeleteReview}
          yes={text.yesDelete}
          onConfirm={() => remove(review.id)}
        />
      </div>
    </section>
  )
}
