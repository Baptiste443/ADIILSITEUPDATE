<?php
/**
 * Classe PayPalAPI - Gestion des appels à l'API PayPal
 */

class PayPalAPI
{
    private $client_id;
    private $client_secret;
    private $api_url;
    private $access_token = null;

    public function __construct($client_id, $client_secret, $api_url)
    {
        $this->client_id = $client_id;
        $this->client_secret = $client_secret;
        $this->api_url = $api_url;
    }

    /**
     * Obtenir un token d'accès
     */
    private function getAccessToken()
    {
        if ($this->access_token) {
            return $this->access_token;
        }

        $auth = base64_encode($this->client_id . ':' . $this->client_secret);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->api_url . '/v1/oauth2/token');
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
        curl_setopt($ch, CURLOPT_USERPWD, $this->client_id . ':' . $this->client_secret);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code === 200) {
            $data = json_decode($response, true);
            $this->access_token = $data['access_token'];
            return $this->access_token;
        }

        return null;
    }

    /**
     * Capturer une commande PayPal
     */
    public function captureOrder($order_id)
    {
        $access_token = $this->getAccessToken();
        if (!$access_token) {
            error_log('PayPal: Impossible d\'obtenir un token d\'accès');
            return false;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->api_url . '/v2/checkout/orders/' . $order_id . '/capture');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (in_array($http_code, [200, 201])) {
            $data = json_decode($response, true);
            error_log('PayPal: Commande capturée avec succès - ' . $order_id);
            return $data;
        }

        error_log('PayPal: Erreur lors de la capture de la commande - Code: ' . $http_code . ' - Réponse: ' . $response);
        return false;
    }

    /**
     * Vérifier les détails d'une commande
     */
    public function getOrderDetails($order_id)
    {
        $access_token = $this->getAccessToken();
        if (!$access_token) {
            return false;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->api_url . '/v2/checkout/orders/' . $order_id);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code === 200) {
            return json_decode($response, true);
        }

        return false;
    }
}
