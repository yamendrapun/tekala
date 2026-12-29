import { useQueryClient } from '@tanstack/react-query'
import { Link, useNavigate, useParams } from 'react-router'
import { asForm } from '../../admin/asForm'
import { IdeaForm } from '../../admin/IdeaForm'
import { nameIn } from '../../admin/nameIn'
import { PictureField } from '../../admin/PictureField'
import type { AdminCraft, AdminIdea } from '../../admin/types'
import { useAllCrafts } from '../../admin/useAllCrafts'
import { ConfirmButton } from '../../components/ConfirmButton'
import { Form } from '../../components/Form'
import { LoadError } from '../../components/LoadError'
import { api, ApiError } from '../../lib/api'
import { useApi } from '../../lib/useApi'
import { usePageTitle } from '../../lib/usePageTitle'
import { ProductPicture } from '../../products/ProductPicture'
import { useLocale, useText } from '../../text/locale'
import { NotFoundPage } from '../NotFoundPage'

export function IdeaPage() {
  const text = useText()
  const { id = '' } = useParams()
  const idea = useApi<{ data: AdminIdea }>(`/admin/product-ideas/${encodeURIComponent(id)}`, { alwaysFresh: true })
  const crafts = useAllCrafts()

  if (idea.error instanceof ApiError && idea.error.status === 404) return <NotFoundPage />
  if (idea.isError) return <LoadError error={idea.error} onRetry={idea.refetch} />
  if (crafts.isError) return <LoadError error={crafts.error} onRetry={crafts.refetch} />
  if (idea.isPending || crafts.isPending) return <p role="status">{text.loading}</p>

  // The key starts the forms again for another idea
  return <Details key={idea.data.data.id} idea={idea.data.data} crafts={crafts.data} />
}

function Details({ idea, crafts }: { idea: AdminIdea; crafts: AdminCraft[] }) {
  const text = useText()
  const name = nameIn(useLocale(), idea)
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const address = `/admin/product-ideas/${idea.id}`
  usePageTitle(name)

  async function send(path: string, method: 'POST' | 'PATCH' | 'DELETE', body?: unknown) {
    await api(path, { method, body })
    await queryClient.invalidateQueries()
  }

  async function remove() {
    await api(address, { method: 'DELETE' })
    // Not at once, because this page would ask for the idea that is gone
    await queryClient.invalidateQueries({ refetchType: 'none' })
    navigate('/admin/ideas', { replace: true })
  }

  return (
    <div className="max-w-2xl">
      <Link to="/admin/ideas" className="underline">
        {text.ideas}
      </Link>
      <h1 className="mt-1 text-3xl font-bold">{name}</h1>
      <p className="mt-2 mb-6 flex flex-wrap gap-x-5">
        <span className="font-medium">{text.ideaStatus[idea.status]}</span>
        <span>{text.votes(idea.votes_count)}</span>
      </p>

      <IdeaForm crafts={crafts} idea={idea} />

      <section className="mt-8 rounded-lg border border-stone-200 bg-white p-5">
        <h2 className="mb-2 text-xl font-bold">{idea.status === 'in_shop' ? text.ideaStatus.in_shop : text.hasArrived}</h2>
        {idea.status === 'in_shop' ? (
          <p>{text.voteIsClosed}</p>
        ) : (
          <>
            <p>{text.hasArrivedNote}</p>
            <ConfirmButton
              label={text.closeVote}
              question={text.reallyCloseVote(idea.votes_count)}
              yes={text.yesCloseVote}
              onConfirm={() => send(address, 'PATCH', { status: 'in_shop' })}
            />
          </>
        )}
      </section>

      <section className="mt-6 rounded-lg border border-stone-200 bg-white p-5">
        <h2 className="mb-4 text-xl font-bold">{text.pictureFile}</h2>
        {idea.image && (
          <div className="mb-4">
            <div className="w-32">
              <ProductPicture picture={{ ...idea.image, alt: name }} origin={idea.origin} size="small" />
            </div>
            <ConfirmButton
              label={text.remove}
              fullLabel={`${text.remove}: ${text.pictureFile}`}
              question={text.reallyDeletePicture}
              yes={text.yesDelete}
              onConfirm={() => send(`${address}/image`, 'DELETE')}
            />
          </div>
        )}
        <Form
          onSubmit={(values) => send(`${address}/image`, 'POST', asForm(values))}
          submitLabel={text.savePicture}
          savedMessage={text.saved}
          isEmptiedAfterwards
        >
          {(errors) => <PictureField errors={errors.image} />}
        </Form>
      </section>

      <div className="mt-8 border-t border-stone-200 pt-4">
        <ConfirmButton
          label={text.deleteIdea}
          question={text.reallyDeleteIdea}
          yes={text.yesDelete}
          onConfirm={remove}
        />
      </div>
    </div>
  )
}
