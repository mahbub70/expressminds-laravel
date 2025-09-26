<?php

namespace App\Http\Requests\Api\Order;

use App\Http\Requests\Api\Order\Rules\OptionMarketRule;
use App\Http\Requests\Api\Order\Rules\OptionsQuantityRule;
use App\Http\Requests\Api\Order\Rules\OptionTypeRule;
use App\Http\Requests\Api\Order\Rules\OrderSideRule;
use Illuminate\Foundation\Http\FormRequest;
use Auth;

class OptionsStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'market' => ['bail', 'required', new OptionMarketRule()],
            'type' => ['bail', 'required', new OptionTypeRule()],
            'side' => ['bail', 'required', new OrderSideRule()],
            'quantity' => ['bail', 'required', new OptionsQuantityRule()],
        ];
    }
}
