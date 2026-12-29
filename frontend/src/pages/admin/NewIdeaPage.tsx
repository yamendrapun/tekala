import { Link, useNavigate } from 'react-router'
import { IdeaForm } from '../../admin/IdeaForm'
import { useAllCrafts } from '../../admin/useAllCrafts'
import { LoadError } from '../../components/LoadError'
import { usePageTitle } from '../../lib/usePageTitle'
import { useText } from '../../text/locale'

export function NewIdeaPage() {
  const text = useText()
  const navigate = useNavigate()
  const crafts = useAllCrafts()
  usePageTitle(text.newIdea)

  return (
    <div className="max-w-2xl">
      <Link to="/admin/ideas" className="underline">
        {text.ideas}
      </Link>
      <h1 className="mt-1 mb-6 text-3xl font-bold">{text.newIdea}</h1>

      {crafts.isPending ? (
        <p role="status">{text.loading}</p>
      ) : crafts.isError ? (
        <LoadError error={crafts.error} onRetry={crafts.refetch} />
      ) : (
        // The next step is the picture, which needs a saved idea
        <IdeaForm crafts={crafts.data} onSaved={(idea) => navigate(`/admin/ideas/${idea.id}`, { replace: true })} />
      )}
    </div>
  )
}
