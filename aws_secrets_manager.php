<?php

namespace aw2\aws_secrets_manager;

use Aws\SecretsManager\SecretsManagerClient;
use Aws\Exception\AwsException;

/**
 * Get secret value from AWS Secrets Manager.
 *
 * Inputs:
 *   config     : array
 *   secret_name: string (Secret name or ARN)
 *   decode_json: boolean
 */

\aw2_library::add_service(
    'aws_secrets_manager.get_secret',
    'Get AWS Secret',
    ['namespace' => __NAMESPACE__]
);

function get_secret($atts, $content = null, $shortcode = null)
{
    if (\aw2_library::pre_actions('all', $atts, $content, $shortcode) == false) {
        return;
    }

    $atts = \aw2_library::shortcode_atts([
        'config'      => [],
        'secret_name' => '',
        'decode_json' => true
    ], $atts);

    $config = $atts['config'];
    $secret_name = trim($atts['secret_name']);

    // Validate inputs
    if (!is_array($config) || empty($secret_name)) {
        return [
            'status' => 'error',
            'message' => 'AWS config and secret_name are required.'
        ];
    }

    try {

        $client_config = [
            'version' => $config['aws_version'],
            'region'  => $config['aws_region'],
        ];

        // Optional named AWS profile.
        // If omitted, AWS SDK uses its default credential provider chain.
        if (!empty($config['profile'])) {
            $client_config['profile'] = $config['profile'];
        }

        $client = new SecretsManagerClient($client_config);

        $result = $client->getSecretValue([
            'SecretId' => $secret_name
        ]);

        if (isset($result['SecretString'])) {

            $secret = $result['SecretString'];

            // Decode JSON secrets when requested.
            if ($atts['decode_json']) {
                $decoded = json_decode($secret, true);

                if (json_last_error() === JSON_ERROR_NONE) {
                    $secret = $decoded;
                }
            }

        } elseif (isset($result['SecretBinary'])) {

            $secret = $result['SecretBinary'];

        } else {

            return [
                'status' => 'error',
                'message' => 'Secret value not found.'
            ];
        }

        return [
            'status' => 'success',
            'message' => 'Secret retrieved successfully.',
            'data' => $secret
        ];

    } catch (AwsException $e) {

        return [
            'status' => 'error',
            'message' => $e->getAwsErrorMessage()
                ?: 'Unable to retrieve AWS secret.',
            'code' => $e->getAwsErrorCode()
        ];

    } catch (\Throwable $e) {

        return [
            'status' => 'error',
            'message' => $e->getMessage()
        ];
    }
}
