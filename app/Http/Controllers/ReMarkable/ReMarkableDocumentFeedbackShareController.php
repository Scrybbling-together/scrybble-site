<?php

namespace App\Http\Controllers\ReMarkable;

use App\Http\Controllers\Controller;
use App\Http\Requests\RemarkableDocumentShareRequest;
use App\Http\Resources\RemarkableDocumentShareResource;
use App\Models\RemarkableDocumentShare;
use Illuminate\Support\Facades\Auth;

class ReMarkableDocumentFeedbackShareController extends Controller
{
    public function __invoke(RemarkableDocumentShareRequest $request)
    {
        $arr = array_merge($request->validated(), ['user_id' => Auth::id()]);

        return RemarkableDocumentShareResource::make(RemarkableDocumentShare::create($arr));
    }
}
