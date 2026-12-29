import { useQueryClient } from '@tanstack/react-query'
import { Link, useSearchParams } from 'react-router'
import type { StockMovement } from '../../admin/types'
import { useCraft } from '../../admin/useCraft'
import { Form } from '../../components/Form'
import { LoadError } from '../../components/LoadError'
import { Pagination } from '../../components/Pagination'
import { SelectField } from '../../components/SelectField'
import { TextField } from '../../components/TextField'
import { Time } from '../../components/Time'
import { api } from '../../lib/api'
import { useApi } from '../../lib/useApi'
import { withQuery } from '../../lib/withQuery'
import type { Page } from '../../products/types'
import { useText } from '../../text/locale'

export function CraftStockPage() {
  const text = useText()
  const craft = useCraft()
  const queryClient = useQueryClient()

  async function change(values: Record<string, FormDataEntryValue>) {
    await api(`/admin/products/${craft.id}/stock`, { method: 'POST', body: values })
    await queryClient.invalidateQueries()
  }

  return (
    <>
      <section className="rounded-lg border border-stone-200 bg-white p-5">
        <h2 className="mb-4 text-xl font-bold">{text.changeStock}</h2>
        <Form onSubmit={change} submitLabel={text.save} savedMessage={text.saved} isEmptiedAfterwards>
          {(errors) => (
            <div className="grid gap-5 sm:grid-cols-2">
              <TextField label={text.howMany} name="change" type="number" hint={text.howManyHint} errors={errors.change} />
              <SelectField label={text.reason} name="reason" errors={errors.reason}>
                <option value="restock">{text.stockReason.restock}</option>
                <option value="correction">{text.stockReason.correction}</option>
              </SelectField>
            </div>
          )}
        </Form>
      </section>

      <History craftId={craft.id} />
    </>
  )
}

function History({ craftId }: { craftId: number }) {
  const text = useText()
  const [params] = useSearchParams()
  const history = useApi<Page<StockMovement>>(
    withQuery(`/admin/products/${craftId}/stock`, { page: params.get('page') }),
    { keepPrevious: true, alwaysFresh: true },
  )

  return (
    <section className="mt-8">
      <h2 className="mb-3 text-xl font-bold">{text.stockHistory}</h2>
      {history.isPending ? (
        <p role="status">{text.loading}</p>
      ) : history.isError ? (
        <LoadError error={history.error} onRetry={history.refetch} />
      ) : history.data.data.length === 0 ? (
        <p>{text.noHistory}</p>
      ) : (
        <>
          <ul className="divide-y divide-stone-200 rounded-lg border border-stone-200 bg-white px-5">
            {history.data.data.map((movement, index) => (
              <li key={index} className="flex justify-between gap-4 py-3">
                <div>
                  <p>
                    {text.stockReason[movement.reason]}
                    {movement.order_number && (
                      <>
                        {' '}
                        <Link to={`/admin/orders/${movement.order_number}`} className="underline">
                          {movement.order_number}
                        </Link>
                      </>
                    )}
                  </p>
                  <p className="text-sm text-stone-600">
                    <Time value={movement.created_at} withHour />
                    {movement.changed_by && ` · ${movement.changed_by}`}
                  </p>
                </div>
                <p className="font-semibold">{movement.change > 0 ? `+${movement.change}` : movement.change}</p>
              </li>
            ))}
          </ul>
          <Pagination
            current={history.data.meta.current_page}
            last={history.data.meta.last_page}
            addressOf={(page) => withQuery(`/admin/crafts/${craftId}/stock`, { page })}
          />
        </>
      )}
    </section>
  )
}
