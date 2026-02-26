<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReceiptRequest;
use App\Models\Receipt;
use EchoLabs\Prism\Enums\Provider;
use EchoLabs\Prism\Prism;
use EchoLabs\Prism\ValueObjects\Messages\UserMessage;
use Illuminate\Support\Facades\Storage;

class ReceiptController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(StoreReceiptRequest $request)
    {
        // Store the uploaded image
        $path = $request->file('image')->store('receipts', 'public');

        // Define the JSON schema for structured output
        $schema = [
            'type' => 'object',
            'properties' => [
                'vendor' => [
                    'type' => 'string',
                    'description' => 'The name of the vendor/store',
                ],
                'date' => [
                    'type' => 'string',
                    'description' => 'The date of the purchase in YYYY-MM-DD format',
                ],
                'time' => [
                    'type' => 'string',
                    'description' => 'The time of purchase if available',
                    'nullable' => true,
                ],
                'items' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string'],
                            'quantity' => ['type' => 'number'],
                            'price' => ['type' => 'number'],
                        ],
                        'required' => ['name', 'price'],
                    ],
                ],
                'subtotal' => [
                    'type' => 'number',
                    'description' => 'The subtotal before tax',
                    'nullable' => true,
                ],
                'tax' => [
                    'type' => 'number',
                    'description' => 'The tax amount',
                    'nullable' => true,
                ],
                'total' => [
                    'type' => 'number',
                    'description' => 'The total amount paid',
                ],
                'payment_method' => [
                    'type' => 'string',
                    'description' => 'The payment method used if available',
                    'nullable' => true,
                ],
            ],
            'required' => ['vendor', 'date', 'total'],
        ];

        // Use Prism to process the receipt image with GPT-4o
        $response = Prism::structured()
            ->using(Provider::OpenAI, 'gpt-4o')
            ->withMessages([
                UserMessage::make([
                    'Extract all relevant information from this receipt image.',
                    'Ensure all monetary values are numeric (not strings).',
                    'Return the data in the specified JSON format.',
                ])->image(Storage::disk('public')->path($path), 'image/jpeg'),
            ])
            ->withStructuredOutput('receipt_data', $schema)
            ->withMaxTokens(2000)
            ->generate();

        // Get the structured data from the response
        $parsedData = $response->structured;

        // Create the receipt record
        $receipt = Receipt::create([
            'image_path' => $path,
            'parsed_data' => $parsedData,
        ]);

        // Return the parsed data back to Inertia
        return back()->with([
            'receipt' => $receipt,
            'parsed_data' => $parsedData,
        ]);
    }
}
