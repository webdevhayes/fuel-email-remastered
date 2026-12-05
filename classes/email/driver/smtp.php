<?php
/**
 * Fuel is a fast, lightweight, community driven PHP 5.4+ framework.
 *
 * @package    Fuel
 * @version    1.9-dev
 * @author     Fuel Development Team
 * @license    MIT License
 * @copyright  2010-2026 Fuel Development Team
 * @link       https://fuelphp.com
 */

namespace Email;

class SmtpConnectionException extends \FuelException {}

class SmtpCommandFailureException extends \EmailSendingFailedException {}

class SmtpTimeoutException extends \EmailSendingFailedException {}

class SmtpAuthenticationFailedException extends \FuelException {}

class Email_Driver_Smtp extends \Email_Driver
{
	/**
	 * Class destructor
	 */
	function __destruct()
	{
		// makes sure any open connections will be closed
		if ($this->smtp_connection)
		{
			try
			{
				$this->smtp_disconnect();
			}
			catch (\Throwable $error)
			{
				// Destructors cannot report delivery status; sending already did.
				$this->smtp_abort();
			}
		}
	}

	/**
	 * The SMTP connection
	 */
	protected $smtp_connection = null;

	/**
	 * Initiates the sending process.
	 *
	 * @return  bool    success boolean
	 */
	protected function _send()
	{
		// send the email
		try
		{
			return $this->_send_email();
		}

		// something failed
		catch (\Throwable $e)
		{
			// A failed write may leave the peer inside DATA. Close immediately,
			// preserving the original failure instead of writing QUIT into data.
			$this->smtp_abort();

			// rethrow the exception
			throw $e;
		}
	}

	/**
	 * Sends the actual email
	 *
	 * @return  bool    success boolean
	 */
	protected function _send_email()
	{
		$message = $this->build_message(true);

		if(empty($this->config['smtp']['host']) or empty($this->config['smtp']['port']))
		{
			throw new \FuelException('Must supply a SMTP host and port, none given.');
		}

		// Use authentication?
		$authenticate = (empty($this->smtp_connection) and ! empty($this->config['smtp']['username']) and ! empty($this->config['smtp']['password']));

		// Connect
		$this->smtp_connect();

		// Authenticate when needed
		$authenticate and $this->smtp_authenticate();

		// Set return path
		$return_path = empty($this->config['return_path']) ? $this->config['from']['email'] : $this->config['return_path'];
		$this->smtp_send('MAIL FROM:<' . $return_path .'>', 250);

		foreach(array('to', 'cc', 'bcc') as $list)
		{
			foreach($this->{$list} as $recipient)
			{
				$this->smtp_send('RCPT TO:<'.$recipient['email'].'>', array(250, 251));
			}
		}

		// Prepare for data sending
		$this->smtp_send('DATA', 354);

		// Normalize message line endings before SMTP transparency. Every line is
		// dot-stuffed exactly once and sent with the protocol's CRLF separator.
		$lines = preg_split('/\r\n|\r|\n/', $message['header'].$message['body']);

		foreach($lines as $line)
		{
			if(substr($line, 0, 1) === '.')
			{
				$line = '.'.$line;
			}

			static::write_transport($this->smtp_connection, $line."\r\n");
		}

		// Finish the message
		$this->smtp_send('.', 250);

		// Close the connection if we're not using pipelining
		$this->pipelining or $this->smtp_disconnect();

		return true;
	}

	/**
	 * Connects to the given smtp and says hello to the other server.
	 */
	protected function smtp_connect()
	{
		// re-use the existing connection
		if ( ! empty($this->smtp_connection))
		{
			return;
		}

		// add a transport if not given
		if (strpos($this->config['smtp']['host'], '://') === false)
		{
			$this->config['smtp']['host'] = 'tcp://'.$this->config['smtp']['host'];
		}

		$context = stream_context_create();
		if (is_array($this->config['smtp']['options']) and ! empty($this->config['smtp']['options']))
		{
			// PHP 8.3+
			if (PHP_VERSION_ID >= 80300)
			{
				stream_context_set_options($context, $this->config['smtp']['options']);
			}

			// deprecated from PHP 8.4+
			else
			{
				stream_context_set_option($context, $this->config['smtp']['options']);
			}
		}

		$this->smtp_connection = stream_socket_client(
			$this->config['smtp']['host'].':'.$this->config['smtp']['port'],
			$error_number,
			$error_string,
			$this->config['smtp']['timeout'],
			STREAM_CLIENT_CONNECT,
			$context
		);

		if(empty($this->smtp_connection))
		{
			throw new SmtpConnectionException('Could not connect to SMTP: ('.$error_number.') '.$error_string);
		}

		// Clear the smtp response
		$this->smtp_get_response();

		// Just say hello!
		try
		{
			$this->smtp_send('EHLO'.' '.\Input::server('SERVER_NAME', 'localhost.local'), 250);
		}
		catch(SmtpCommandFailureException $e)
		{
			// Didn't work? Try HELO
			$this->smtp_send('HELO'.' '.\Input::server('SERVER_NAME', 'localhost.local'), 250);
		}

		// Enable TLS encryption if needed, and we're connecting using TCP
		if (\Arr::get($this->config, 'smtp.starttls', false) and strpos($this->config['smtp']['host'], 'tcp://') === 0)
		{
			try
			{
				$this->smtp_send('STARTTLS', 220);
				if ( ! stream_socket_enable_crypto($this->smtp_connection, true, STREAM_CRYPTO_METHOD_TLS_CLIENT))
				{
					throw new SmtpConnectionException('STARTTLS failed, Crypto client can not be enabled.');
    			}
			}
			catch(SmtpCommandFailureException $e)
			{
				throw new SmtpConnectionException('STARTTLS failed, invalid return code received from server.');
			}

			// Say hello again, the service list might be updated (see RFC 3207 section 4.2)
			try
			{
				$this->smtp_send('EHLO'.' '.\Input::server('SERVER_NAME', 'localhost.local'), 250);
			}
			catch(SmtpCommandFailureException $e)
			{
				// Didn't work? Try HELO
				$this->smtp_send('HELO'.' '.\Input::server('SERVER_NAME', 'localhost.local'), 250);
			}
		}

		try
		{
			$this->smtp_send('HELP', 214);
		}
		catch(SmtpCommandFailureException $e)
		{
			// Let this pass as some servers don't support this.
		}
	}

	/**
	 * Close SMTP connection
	 */
	protected function smtp_disconnect()
	{
		try
		{
			$this->smtp_send('QUIT', false);
		}
		catch (\Throwable $error)
		{
			// DATA has already been accepted. A failed goodbye must not turn a
			// successful delivery into an application retry and duplicate mail.
		}
		finally
		{
			$this->smtp_abort();
		}
	}

	/** Close a failed connection without writing another protocol command. */
	protected function smtp_abort()
	{
		if (is_resource($this->smtp_connection))
		{
			fclose($this->smtp_connection);
		}
		$this->smtp_connection = null;
	}

	/**
	 * Performs authentication with the SMTP host
	 */
	protected function smtp_authenticate()
	{
		// Encode login data
		$username = base64_encode($this->config['smtp']['username']);
		$password = base64_encode($this->config['smtp']['password']);

		try
		{
			// Prepare login
			$this->smtp_send('AUTH LOGIN', 334);

			// Send username
			$this->smtp_send($username, 334);

			// Send password
			$this->smtp_send($password, 235);

		}
		catch(SmtpCommandFailureException $e)
		{
			throw new SmtpAuthenticationFailedException('Failed authentication.', 0, $e);
		}

	}

	/**
	 * Sends data to the SMTP host
	 *
	 * @param   string              $data           The SMTP command
	 * @param   string|bool|string  $expecting      The expected response
	 * @param   bool                $return_number  Set to true to return the status number
	 *
	 * @throws \SmtpCommandFailureException When the command failed an expecting is not set to false.
	 * @throws \SmtpTimeoutException        SMTP connection timed out
	 *
	 * @return   mixed                         Result or result number, false when expecting is false
	 */
	protected function smtp_send(#[\SensitiveParameter] $data, $expecting, $return_number = false)
	{
		// Commands are single protocol lines, including the EHLO hostname and
		// authentication exchanges. This boundary is independent of send(false).
		if ( ! is_string($data) or preg_match('/[\x00-\x1f\x7f]/', $data))
		{
			throw new SmtpCommandFailureException('Invalid control character in SMTP command.');
		}
		! is_array($expecting) and $expecting !== false and $expecting = array($expecting);

		stream_set_timeout($this->smtp_connection, $this->config['smtp']['timeout']);
		try
		{
			static::write_transport($this->smtp_connection, $data . "\r\n");
		}
		catch (\EmailSendingFailedException $error)
		{
			if ($expecting === false)
			{
				return false;
			}
			throw new SmtpCommandFailureException('Failed writing SMTP command.', 0, $error);
		}

		$info = stream_get_meta_data($this->smtp_connection);
		if($info['timed_out'])
		{
			throw new SmtpTimeoutException('SMTP connection timed out.');
		}

		// Get the reponse
		$response = $this->smtp_get_response();

		// Get the reponse number
		$number = (int) substr(trim($response), 0, 3);

		// Check against expected result
		if($expecting !== false and ! in_array($number, $expecting))
		{
			$verb = strtoupper(explode(' ', $data, 2)[0]);
			$label = in_array($verb, array('EHLO', 'HELO', 'HELP', 'STARTTLS', 'AUTH', 'MAIL', 'RCPT', 'DATA', 'QUIT'), true)
				? $verb : ($data === '.' ? 'end of DATA' : 'authentication exchange');
			// Never expose commands/credentials or server text that may echo them.
			throw new SmtpCommandFailureException('Unexpected SMTP reply for '.$label.': expected '.join(' or ', $expecting).', received '.$number.'.');
		}

		if($return_number)
		{
			return $number;
		}

		return $response;
	}

	/**
	 * Get SMTP response
	 *
	 * @throws \SmtpTimeoutException
	 *
	 * @return  string  SMTP response
	 */
	protected function smtp_get_response()
	{
		$data = '';

		// set the timeout.
		stream_set_timeout($this->smtp_connection, $this->config['smtp']['timeout']);

		while($str = fgets($this->smtp_connection, 512))
		{
			$info = stream_get_meta_data($this->smtp_connection);
			if($info['timed_out'])
			{
				throw new SmtpTimeoutException('SMTP connection timed out.');
			}

			$data .= $str;

			if (substr($str, 3, 1) === ' ')
			{
				break;
			}
		}

		return $data;
	}

}
