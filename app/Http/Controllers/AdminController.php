<?php

namespace App\Http\Controllers;

use App\Actions\OrganizerRequests\ApproveOrganizerRequest;
use App\Actions\OrganizerRequests\RejectOrganizerRequest as RejectAction;
use App\Exceptions\OrganizerRequestException;
use App\Http\Requests\Admin\RejectOrganizerRequestForm;
use App\Models\OrganizerRequest;
use App\Support\ErrorHandler;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Panel Blade du back-office : mêmes Actions que l’API JSON, réponses en redirection.
 * La logique métier reste dans App\Actions ; ce contrôleur ne fait que l’adapter au HTML.
 */
class AdminController extends Controller
{
    /** File d’attente paginée ; le filtre de statut permet de relire l’historique. */
    public function index(Request $request): View
    {
        $status = $request->query('status');
        if (! in_array($status, OrganizerRequest::STATUSES, true)) {
            $status = OrganizerRequest::PENDING;
        }

        $demandes = OrganizerRequest::forOrganizers()->with(['requestedRole', 'reviewer'])
            ->where('statut', $status)
            ->orderByDesc('date_creation')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('admin-panel', [
            'demandes' => $demandes,
            'statut' => $status,
            'statuts' => OrganizerRequest::STATUSES,
            'enAttente' => OrganizerRequest::forOrganizers()->pending()->count(),
        ]);
    }

    /** Approuve puis crée le compte organisateur, via l’Action partagée avec l’API. */
    public function approve(Request $request, string $id, ApproveOrganizerRequest $approve): RedirectResponse
    {
        return $this->process(
            $request,
            fn () => $approve->handle($id, $request->user()),
            'Demande approuvée, compte organisateur créé.'
        );
    }

    /** Refuse avec le motif validé, sans créer de compte. */
    public function reject(RejectOrganizerRequestForm $request, string $id, RejectAction $reject): RedirectResponse
    {
        return $this->process(
            $request,
            fn () => $reject->handle($id, $request->user(), $request->validated('reason')),
            'Demande refusée.'
        );
    }

    /** Traduit les conflits métier et les erreurs SQL en messages flash du panel. */
    private function process(Request $request, Closure $action, string $message): RedirectResponse
    {
        try {
            $action();

            return redirect()->route('admin.panel')->with('success', $message);
        } catch (ModelNotFoundException) {
            return $this->fail($request, ErrorHandler::ORGANIZER_REQUEST_NOT_FOUND, 404);
        } catch (OrganizerRequestException $exception) {
            return $this->fail($request, $exception->errorCode, $exception->httpStatus);
        } catch (UniqueConstraintViolationException) {
            // Une création de compte concurrente peut intervenir après les vérifications métier.
            return $this->fail($request, ErrorHandler::ORGANIZER_REQUEST_ACCOUNT_CONFLICT, 409);
        } catch (QueryException $exception) {
            report($exception);

            return $this->fail($request, ErrorHandler::ORGANIZER_REQUEST_FAILED, 503);
        }
    }

    /** Renvoie toujours vers le panel : l’admin garde sa file sous les yeux. */
    private function fail(Request $request, string $code, int $status): RedirectResponse
    {
        /** @var RedirectResponse $response */
        $response = ErrorHandler::respond($request, $code, $status, 'admin.panel');

        return $response;
    }
}
