import { Link } from 'react-router'
import { ProductPicture } from '../products/ProductPicture'
import { useText } from '../text/locale'
import type { Idea } from './types'
import { VoteButton } from './VoteButton'

export function IdeaCard({ idea }: { idea: Idea }) {
  const text = useText()

  return (
    <article className="flex h-full flex-col rounded-lg border border-stone-200 bg-white p-4">
      {/* The name is right below, so nobody needs to hear it twice */}
      <ProductPicture picture={idea.image && { ...idea.image, alt: '' }} origin={idea.origin} size="small" />

      <p className="mt-4 flex justify-between gap-4 text-sm text-stone-600">
        <span>{text[idea.origin]}</span>
        {idea.status === 'planned' && <span className="font-medium text-orange-900">{text.planned}</span>}
      </p>
      <h2 className="text-xl font-bold">{idea.name}</h2>
      <p className="mt-1 mb-4 text-stone-700">{idea.description}</p>

      <div className="mt-auto border-t border-stone-200 pt-4">
        {idea.status === 'in_shop' ? (
          <div className="flex flex-wrap items-center justify-between gap-x-4">
            <p className="font-medium">{text.votes(idea.votes_count)}</p>
            {idea.product_slug && (
              <Link
                to={`/products/${idea.product_slug}`}
                aria-label={`${text.seeIt}: ${idea.name}`}
                className="py-2.5 font-medium underline"
              >
                {text.seeIt}
              </Link>
            )}
          </div>
        ) : (
          <VoteButton idea={idea} />
        )}
      </div>
    </article>
  )
}
